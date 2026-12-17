<?php

use App\Modules\Attendance\AttendanceServiceProvider;
use App\Modules\Core\CoreServiceProvider;
use App\Modules\Recruitment\RecruitmentServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    CoreServiceProvider::class,
    AttendanceServiceProvider::class,
    RecruitmentServiceProvider::class,
];
