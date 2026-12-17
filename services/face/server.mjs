import http from 'node:http';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { createRequire } from 'node:module';
import jpeg from 'jpeg-js';

const require = createRequire(import.meta.url);
const __dirnameEarly = path.dirname(fileURLToPath(import.meta.url));
const HumanPkg = require(path.resolve(__dirnameEarly, 'node_modules/@vladmandic/human/dist/human.node-wasm.js'));
const Human = HumanPkg.Human || HumanPkg.default;

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const rootEnvPath = path.resolve(__dirname, '../../.env');

// Baca FACE_SERVICE_TOKEN dari .env root bila belum ada di process.env
function readEnvValue(key, fallback = '') {
  if (process.env[key]) return process.env[key];
  if (fs.existsSync(rootEnvPath)) {
    const lines = fs.readFileSync(rootEnvPath, 'utf8').split(/\r?\n/);
    for (const line of lines) {
      const m = line.match(new RegExp(`^${key}=(.*)$`));
      if (m) return m[1].trim().replace(/^["']|["']$/g, '');
    }
  }
  return fallback;
}

const HOST = '127.0.0.1'; // Wajib hanya bind pada loopback lokal
const PORT = parseInt(readEnvValue('FACE_SERVICE_PORT', '8090'), 10);
const SECRET_TOKEN = readEnvValue('FACE_SERVICE_TOKEN', '');
const MAX_BODY_BYTES = 12 * 1024 * 1024;

// Konfigurasi backend WASM & model lokal melalui loopback HTTP internal (tanpa internet)
const wasmDir = path.resolve(__dirname, 'node_modules/@tensorflow/tfjs-backend-wasm/dist');
const modelsDir = path.resolve(__dirname, 'node_modules/@vladmandic/human/models');

let human = null;
let engineReady = false;
let initError = null;

async function initHuman() {
  human = new Human({
    backend: 'wasm',
    wasmPath: wasmDir + path.sep,
    modelBasePath: `http://${HOST}:${PORT}/_models/`,
    debug: false,
    async: true,
    cacheSensitivity: 0,
    filter: { enabled: false },
    face: {
      enabled: true,
      detector: { enabled: true, maxDetected: 3, minConfidence: 0.45, return: false },
      mesh: { enabled: true },
      iris: { enabled: false },
      description: { enabled: true },
      emotion: { enabled: false },
      antispoof: { enabled: true },
      liveness: { enabled: true },
    },
    body: { enabled: false },
    hand: { enabled: false },
    object: { enabled: false },
    gesture: { enabled: false },
    segmentation: { enabled: false },
  });

  await human.load();
  const loadedModels = Object.keys(human.models.loaded()).filter((k) => human.models.loaded()[k]);
  if (loadedModels.length === 0) {
    throw new Error('Tidak ada model wajah yang berhasil dimuat.');
  }
  engineReady = true;
  console.log(`[kobanter-face] Ready on http://${HOST}:${PORT} | Node ${process.version} | backend=${human.tf.getBackend()} | Human ${human.version} | models=${loadedModels.join(',')}`);
}

function decodeDataUriToRgbTensor(dataUri) {
  const clean = String(dataUri || '').replace(/^data:image\/\w+;base64,/, '');
  const buf = Buffer.from(clean, 'base64');
  const hash = crypto.createHash('sha256').update(buf).digest('hex');
  const decoded = jpeg.decode(buf, { useTArray: true });
  const { width, height, data } = decoded;
  const rgb = new Uint8Array(width * height * 3);
  for (let i = 0, j = 0; i < data.length; i += 4, j += 3) {
    rgb[j] = data[i];
    rgb[j + 1] = data[i + 1];
    rgb[j + 2] = data[i + 2];
  }
  const tensor = human.tf.tensor4d(rgb, [1, height, width, 3], 'int32');
  return { tensor, hash, width, height };
}

function cosineSimilarity(a, b) {
  if (!Array.isArray(a) || !Array.isArray(b) || a.length === 0 || a.length !== b.length) return 0;
  let dot = 0;
  let normA = 0;
  let normB = 0;
  for (let i = 0; i < a.length; i++) {
    dot += a[i] * b[i];
    normA += a[i] * a[i];
    normB += b[i] * b[i];
  }
  if (normA === 0 || normB === 0) return 0;
  return dot / (Math.sqrt(normA) * Math.sqrt(normB));
}

function averageNormalizedEmbedding(embeddings) {
  const dim = embeddings[0].length;
  const avg = new Array(dim).fill(0);
  for (const emb of embeddings) {
    for (let i = 0; i < dim; i++) avg[i] += emb[i];
  }
  let norm = 0;
  for (let i = 0; i < dim; i++) {
    avg[i] /= embeddings.length;
    norm += avg[i] * avg[i];
  }
  norm = Math.sqrt(norm) || 1;
  return avg.map((v) => Number((v / norm).toFixed(6)));
}

function evaluateChallengeSteps(frameDetails, steps) {
  if (!Array.isArray(steps) || steps.length === 0) return { passed: true, detail: 'No steps' };
  const yaws = frameDetails.map((f) => f.yaw ?? 0);
  const yawRange = Math.max(...yaws) - Math.min(...yaws);

  for (const step of steps) {
    const code = step?.code;
    if (code === 'turn_left' || code === 'turn_right') {
      // Pada PoC, cek adanya perubahan sudut yaw kepala antar-frame (>= 0.06 rad ~ 3.5 deg)
      if (yawRange < 0.05) {
        return { passed: false, detail: `Perubahan arah kepala terlalu kecil (range yaw ${yawRange.toFixed(3)} rad).` };
      }
    }
  }
  return { passed: true, detail: `yawRange=${yawRange.toFixed(3)}` };
}

async function analyzeFrames(frames, options = {}) {
  const strictEnrollment = Boolean(options.strictEnrollment);
  const seenHashes = new Set();
  const faceCounts = [];
  const embeddings = [];
  const antispoofScores = [];
  const livenessScores = [];
  const frameDetails = [];

  for (let i = 0; i < frames.length; i++) {
    const { tensor, hash, width } = decodeDataUriToRgbTensor(frames[i]);
    try {
      if (seenHashes.has(hash)) {
        return { ok: false, reason_code: 'IDENTICAL_FRAMES', message: 'Terdeteksi frame kamera identik (indikasi replay gambar statis).' };
      }
      seenHashes.add(hash);

      const res = await human.detect(tensor);
      const faces = res.face || [];
      faceCounts.push(faces.length);

      if (faces.length === 0) {
        return { ok: false, reason_code: 'NO_FACE_DETECTED', message: `Wajah tidak terdeteksi pada frame ke-${i + 1}. Pastikan pencahayaan cukup.` };
      }
      if (faces.length > 1) {
        return { ok: false, reason_code: 'MULTIPLE_FACES', message: `Terdeteksi lebih dari satu wajah (${faces.length}) pada frame ke-${i + 1}.` };
      }

      const face = faces[0];
      if (!face.embedding || face.embedding.length === 0) {
        return { ok: false, reason_code: 'EMBEDDING_FAILED', message: `Gagal mengekstrak fitur wajah pada frame ke-${i + 1}.` };
      }

      const confidence = Number(face.score ?? 0);
      const boxWidthRatio = width > 0 ? Number(((face.box?.[2] ?? 0) / width).toFixed(4)) : 0;
      const yaw = Number(face.rotation?.angle?.yaw ?? 0);
      const pitch = Number(face.rotation?.angle?.pitch ?? 0);

      if (strictEnrollment) {
        if (confidence < 0.50) {
          return {
            ok: false,
            reason_code: 'LOW_FACE_QUALITY',
            message: `Kualitas deteksi wajah terlalu rendah pada frame ke-${i + 1} (${confidence.toFixed(2)}). Pastikan pencahayaan merata dan kamera tidak buram.`,
          };
        }
        if (boxWidthRatio > 0 && boxWidthRatio < 0.16) {
          return {
            ok: false,
            reason_code: 'FACE_TOO_FAR',
            message: `Posisi wajah terlalu jauh pada frame ke-${i + 1}. Dekatkan wajah ke dalam area oval kamera.`,
          };
        }
      }

      embeddings.push(Array.from(face.embedding));
      if (typeof face.real === 'number') antispoofScores.push(face.real);
      if (typeof face.live === 'number') livenessScores.push(face.live);
      frameDetails.push({
        index: i,
        score: confidence,
        boxWidthRatio,
        yaw,
        pitch,
        poseDeviation: Math.abs(yaw) + Math.abs(pitch),
      });
    } finally {
      tensor.dispose();
    }
  }

  // Pisahkan frame frontal/netral (untuk template referensi) dari frame gerakan liveness
  const frontalIndices = frameDetails
    .filter((f) => Math.abs(f.yaw) <= 0.35 && Math.abs(f.pitch) <= 0.35)
    .map((f) => f.index);

  if (strictEnrollment && frontalIndices.length < 2) {
    return {
      ok: false,
      reason_code: 'POSE_NOT_FRONTAL',
      message: 'Registrasi gagal: minimal 2 frame harus menghadap lurus ke kamera dengan ekspresi netral sebelum melakukan gerakan liveness.',
    };
  }

  // Tentukan subset frame untuk membangun embedding (frontal saja bila tersedia)
  const templateIndices = frontalIndices.length >= 2
    ? frontalIndices
    : frameDetails.map((f) => f.index);

  // Cek konsistensi identitas antar-frame (lebih ketat saat registrasi)
  let minInternalSim = 1.0;
  const minConsistencyThreshold = strictEnrollment ? 0.62 : 0.55;
  const refEmb = embeddings[templateIndices[0]];

  for (let i = 0; i < embeddings.length; i++) {
    if (i === templateIndices[0]) continue;
    const pairSim = cosineSimilarity(refEmb, embeddings[i]);
    if (pairSim < minInternalSim) minInternalSim = pairSim;
    const isTemplateFrame = templateIndices.includes(i);
    const requiredSim = isTemplateFrame ? minConsistencyThreshold : 0.52;
    if (pairSim < requiredSim) {
      return {
        ok: false,
        reason_code: 'INCONSISTENT_FRAMES',
        message: strictEnrollment
          ? 'Ekspresi atau posisi wajah berubah terlalu drastis saat registrasi (skor konsistensi ' + pairSim.toFixed(2) + '). Pertahankan ekspresi netral menghadap kamera.'
          : 'Wajah antar-frame tidak konsisten (skor internal ' + pairSim.toFixed(2) + ').',
      };
    }
  }

  const templateEmbeddings = templateIndices.map((idx) => embeddings[idx]);
  const sortedFrontal = [...frameDetails].sort((a, b) => a.poseDeviation - b.poseDeviation);
  const bestFrontalIndex = sortedFrontal[0]?.index ?? 0;

  const avgAntispoof = antispoofScores.length ? antispoofScores.reduce((a, b) => a + b, 0) / antispoofScores.length : null;
  const avgLiveness = livenessScores.length ? livenessScores.reduce((a, b) => a + b, 0) / livenessScores.length : null;
  const avgConfidence = frameDetails.reduce((s, f) => s + f.score, 0) / frameDetails.length;
  const avgBoxRatio = frameDetails.reduce((s, f) => s + f.boxWidthRatio, 0) / frameDetails.length;
  const maxAbsYaw = Math.max(...frameDetails.map((f) => Math.abs(f.yaw)));

  return {
    ok: true,
    faceCounts,
    embedding: averageNormalizedEmbedding(templateEmbeddings),
    bestFrontalIndex,
    antispoofScore: avgAntispoof !== null ? Number(avgAntispoof.toFixed(4)) : null,
    livenessScore: avgLiveness !== null ? Number(avgLiveness.toFixed(4)) : null,
    frameDetails,
    qualityMetrics: {
      total_frames: frames.length,
      frontal_frames_count: frontalIndices.length,
      template_frames_used: templateIndices.length,
      best_frontal_index: bestFrontalIndex,
      avg_confidence: Number(avgConfidence.toFixed(4)),
      avg_box_ratio: Number(avgBoxRatio.toFixed(4)),
      min_internal_similarity: Number(minInternalSim.toFixed(4)),
      max_abs_yaw_rad: Number(maxAbsYaw.toFixed(4)),
    },
  };
}

function sendJson(res, status, data) {
  const body = JSON.stringify(data);
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(body);
}

function readJsonBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    let size = 0;
    req.on('data', (chunk) => {
      size += chunk.length;
      if (size > MAX_BODY_BYTES) {
        reject(new Error('Payload terlalu besar.'));
        req.destroy();
        return;
      }
      chunks.push(chunk);
    });
    req.on('end', () => {
      try {
        resolve(JSON.parse(Buffer.concat(chunks).toString('utf8') || '{}'));
      } catch (e) {
        reject(new Error('JSON tidak valid.'));
      }
    });
    req.on('error', reject);
  });
}

const server = http.createServer(async (req, res) => {
  // Static asset internal untuk loader model & wasm Human (hanya 127.0.0.1)
  if (req.method === 'GET' && (req.url?.startsWith('/_models/') || req.url?.startsWith('/_wasm/'))) {
    const isWasm = req.url.startsWith('/_wasm/');
    const baseDir = isWasm ? wasmDir : modelsDir;
    const relName = path.basename(decodeURIComponent(req.url.replace(/^\/_(models|wasm)\//, '')));
    const filePath = path.join(baseDir, relName);
    if (!fs.existsSync(filePath)) {
      res.writeHead(404);
      return res.end('Not found');
    }
    const mime = relName.endsWith('.json')
      ? 'application/json'
      : relName.endsWith('.wasm')
        ? 'application/wasm'
        : 'application/octet-stream';
    res.writeHead(200, { 'Content-Type': mime });
    return fs.createReadStream(filePath).pipe(res);
  }

  const token = req.headers['x-face-service-token'] || '';
  if (SECRET_TOKEN && token !== SECRET_TOKEN) {
    return sendJson(res, 401, { ok: false, reason_code: 'UNAUTHORIZED', message: 'Token internal tidak valid.' });
  }

  if (req.method === 'GET' && req.url === '/health') {
    return sendJson(res, engineReady ? 200 : 503, {
      ok: engineReady,
      engine: '@vladmandic/human',
      model_version: human ? `human-${human.version}-wasm` : 'unloaded',
      runtime: `Node ${process.version} (${human?.tf?.getBackend() || 'initializing'})`,
      message: engineReady ? 'Face Service siap (mode PoC).' : (initError || 'Sedang memuat model...'),
    });
  }

  if (!engineReady) {
    return sendJson(res, 503, { ok: false, reason_code: 'ENGINE_NOT_READY', message: initError || 'Model Face Service belum selesai dimuat.' });
  }

  const startedAt = Date.now();

  try {
    if (req.method === 'POST' && req.url === '/enroll') {
      const body = await readJsonBody(req);
      const frames = body.frames;
      if (!Array.isArray(frames) || frames.length < 2) {
        return sendJson(res, 422, { ok: false, reason_code: 'INSUFFICIENT_FRAMES', message: 'Minimal 2 frame JPEG diperlukan.' });
      }

      const analyzed = await analyzeFrames(frames, { strictEnrollment: true });
      if (!analyzed.ok) {
        return sendJson(res, 422, { ...analyzed, duration_ms: Date.now() - startedAt });
      }

      const ch = evaluateChallengeSteps(analyzed.frameDetails, body.steps || []);

      return sendJson(res, 200, {
        ok: true,
        engine: '@vladmandic/human',
        model_version: `human-${human.version}-wasm`,
        embedding: analyzed.embedding,
        best_frontal_index: analyzed.bestFrontalIndex,
        quality_metrics: analyzed.qualityMetrics,
        antispoof_score: analyzed.antispoofScore,
        liveness_score: analyzed.livenessScore,
        face_count_per_frame: analyzed.faceCounts,
        challenge_passed: ch.passed,
        challenge_detail: ch.detail,
        duration_ms: Date.now() - startedAt,
      });
    }

    if (req.method === 'POST' && req.url === '/verify') {
      const body = await readJsonBody(req);
      const frames = body.frames;
      const template = body.template;
      const simThreshold = Number(body.similarity_threshold ?? 0.65);
      const spoofThreshold = Number(body.antispoof_threshold ?? 0.50);

      if (!Array.isArray(frames) || frames.length < 2 || !Array.isArray(template)) {
        return sendJson(res, 422, { ok: false, verified: false, reason_code: 'INVALID_INPUT', message: 'Frame dan template wajah diperlukan.' });
      }

      const analyzed = await analyzeFrames(frames);
      if (!analyzed.ok) {
        return sendJson(res, 422, { ...analyzed, verified: false, duration_ms: Date.now() - startedAt });
      }

      const similarity = Number(cosineSimilarity(analyzed.embedding, template).toFixed(4));
      const ch = evaluateChallengeSteps(analyzed.frameDetails, body.steps || []);
      const spoofOk = analyzed.antispoofScore === null || analyzed.antispoofScore >= spoofThreshold;
      const simOk = similarity >= simThreshold;
      const verified = simOk && ch.passed && spoofOk;

      let reasonCode = null;
      let message = 'Verifikasi wajah berhasil.';
      if (!simOk) {
        reasonCode = 'FACE_MISMATCH';
        message = `Wajah tidak cocok dengan referensi (skor ${similarity}, ambang ${simThreshold}).`;
      } else if (!ch.passed) {
        reasonCode = 'LIVENESS_CHALLENGE_FAILED';
        message = `Tantangan liveness tidak terpenuhi (${ch.detail}).`;
      } else if (!spoofOk) {
        reasonCode = 'ANTISPOOF_FAILED';
        message = `Indikasi spoofing/foto terdeteksi (skor ${analyzed.antispoofScore}, ambang ${spoofThreshold}).`;
      }

      return sendJson(res, 200, {
        ok: true,
        verified,
        similarity,
        antispoof_score: analyzed.antispoofScore,
        liveness_score: analyzed.livenessScore,
        challenge_passed: ch.passed,
        challenge_detail: ch.detail,
        face_count_per_frame: analyzed.faceCounts,
        reason_code: reasonCode,
        message,
        duration_ms: Date.now() - startedAt,
      });
    }

    return sendJson(res, 404, { ok: false, message: 'Endpoint tidak ditemukan.' });
  } catch (err) {
    return sendJson(res, 500, { ok: false, reason_code: 'INTERNAL_ERROR', message: err.message });
  }
});

server.listen(PORT, HOST, () => {
  console.log(`[kobanter-face] Listening strictly on http://${HOST}:${PORT}`);
  initHuman().catch((err) => {
    initError = err.message;
    console.error('[kobanter-face] Init error:', err);
  });
});
