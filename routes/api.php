<?php

use App\Http\Controllers\Api\V1\Amil\AmilAddressController;
use App\Http\Controllers\Api\V1\Amil\AmilAvatarController;
use App\Http\Controllers\Api\V1\Amil\AmilCertificationController;
use App\Http\Controllers\Api\V1\Amil\AmilController;
use App\Http\Controllers\Api\V1\Amil\AmilDocumentController;
use App\Http\Controllers\Api\V1\Amil\AmilEducationController;
use App\Http\Controllers\Api\V1\Amil\AmilFamilyMemberController;
use App\Http\Controllers\Api\V1\Amil\AmilTrainingController;
use App\Http\Controllers\Api\V1\Amil\AssignmentController;
use App\Http\Controllers\Api\V1\Amil\EmploymentController;
use App\Http\Controllers\Api\V1\Amil\MembershipController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\MasterData\CityController;
use App\Http\Controllers\Api\V1\MasterData\CountryController;
use App\Http\Controllers\Api\V1\MasterData\DocumentTypeController;
use App\Http\Controllers\Api\V1\MasterData\EducationLevelController;
use App\Http\Controllers\Api\V1\MasterData\EmploymentTypeController;
use App\Http\Controllers\Api\V1\MasterData\OrganizationUnitController;
use App\Http\Controllers\Api\V1\MasterData\OutletController;
use App\Http\Controllers\Api\V1\MasterData\PositionController;
use App\Http\Controllers\Api\V1\MasterData\ProvinceController;
use App\Http\Middleware\EnforceJsonApi;
use Illuminate\Support\Facades\Route;

Route::middleware(EnforceJsonApi::class)
    ->prefix('v1')
    ->group(function () {
        Route::post('/auth/login', [AuthController::class, 'login']);

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::delete('/auth/logout', [AuthController::class, 'logout']);

            // ASUMSI: hanya auth:sanctum untuk saat ini. Permission/scope check
            // (fitur Access Scope & RBAC) akan ditambahkan sebagai middleware/Policy
            // terpisah begitu fitur tersebut diimplementasikan.
            Route::get('/organization-units', [OrganizationUnitController::class, 'index']);
            Route::post('/organization-units', [OrganizationUnitController::class, 'store']);
            Route::get('/organization-units/{organizationUnit}', [OrganizationUnitController::class, 'show']);
            Route::patch('/organization-units/{organizationUnit}', [OrganizationUnitController::class, 'update']);
            Route::post('/organization-units/{organizationUnit}/activate', [OrganizationUnitController::class, 'activate']);
            Route::post('/organization-units/{organizationUnit}/deactivate', [OrganizationUnitController::class, 'deactivate']);
            Route::get('/organization-units/{organizationUnit}/ancestors', [OrganizationUnitController::class, 'ancestors']);
            Route::get('/organization-units/{organizationUnit}/descendants', [OrganizationUnitController::class, 'descendants']);

            // Master geografi: tanpa delete, hanya activate/deactivate (konsisten dengan Organization Unit).
            Route::get('/countries', [CountryController::class, 'index']);
            Route::post('/countries', [CountryController::class, 'store']);
            Route::get('/countries/{country}', [CountryController::class, 'show']);
            Route::patch('/countries/{country}', [CountryController::class, 'update']);
            Route::post('/countries/{country}/activate', [CountryController::class, 'activate']);
            Route::post('/countries/{country}/deactivate', [CountryController::class, 'deactivate']);

            Route::get('/provinces', [ProvinceController::class, 'index']);
            Route::post('/provinces', [ProvinceController::class, 'store']);
            Route::get('/provinces/{province}', [ProvinceController::class, 'show']);
            Route::patch('/provinces/{province}', [ProvinceController::class, 'update']);
            Route::post('/provinces/{province}/activate', [ProvinceController::class, 'activate']);
            Route::post('/provinces/{province}/deactivate', [ProvinceController::class, 'deactivate']);

            Route::get('/cities', [CityController::class, 'index']);
            Route::post('/cities', [CityController::class, 'store']);
            Route::get('/cities/{city}', [CityController::class, 'show']);
            Route::patch('/cities/{city}', [CityController::class, 'update']);
            Route::post('/cities/{city}/activate', [CityController::class, 'activate']);
            Route::post('/cities/{city}/deactivate', [CityController::class, 'deactivate']);

            Route::get('/outlets', [OutletController::class, 'index']);
            Route::post('/outlets', [OutletController::class, 'store']);
            Route::get('/outlets/{outlet}', [OutletController::class, 'show']);
            Route::patch('/outlets/{outlet}', [OutletController::class, 'update']);
            Route::post('/outlets/{outlet}/activate', [OutletController::class, 'activate']);
            Route::post('/outlets/{outlet}/deactivate', [OutletController::class, 'deactivate']);

            // Master jabatan/amanah (.prd/feature/02-master-position.md): tanpa delete, hanya activate/deactivate.
            Route::get('/positions', [PositionController::class, 'index']);
            Route::post('/positions', [PositionController::class, 'store']);
            Route::get('/positions/{position}', [PositionController::class, 'show']);
            Route::patch('/positions/{position}', [PositionController::class, 'update']);
            Route::post('/positions/{position}/activate', [PositionController::class, 'activate']);
            Route::post('/positions/{position}/deactivate', [PositionController::class, 'deactivate']);

            Route::get('/employment-types', [EmploymentTypeController::class, 'index']);
            Route::post('/employment-types', [EmploymentTypeController::class, 'store']);
            Route::get('/employment-types/{employmentType}', [EmploymentTypeController::class, 'show']);
            Route::patch('/employment-types/{employmentType}', [EmploymentTypeController::class, 'update']);
            Route::post('/employment-types/{employmentType}/activate', [EmploymentTypeController::class, 'activate']);
            Route::post('/employment-types/{employmentType}/deactivate', [EmploymentTypeController::class, 'deactivate']);

            // Master pendidikan/dokumen (.prd/feature/04-master-education-document.md): tanpa delete, hanya activate/deactivate.
            Route::get('/education-levels', [EducationLevelController::class, 'index']);
            Route::post('/education-levels', [EducationLevelController::class, 'store']);
            Route::get('/education-levels/{educationLevel}', [EducationLevelController::class, 'show']);
            Route::patch('/education-levels/{educationLevel}', [EducationLevelController::class, 'update']);
            Route::post('/education-levels/{educationLevel}/activate', [EducationLevelController::class, 'activate']);
            Route::post('/education-levels/{educationLevel}/deactivate', [EducationLevelController::class, 'deactivate']);

            Route::get('/document-types', [DocumentTypeController::class, 'index']);
            Route::post('/document-types', [DocumentTypeController::class, 'store']);
            Route::get('/document-types/{documentType}', [DocumentTypeController::class, 'show']);
            Route::patch('/document-types/{documentType}', [DocumentTypeController::class, 'update']);
            Route::post('/document-types/{documentType}/activate', [DocumentTypeController::class, 'activate']);
            Route::post('/document-types/{documentType}/deactivate', [DocumentTypeController::class, 'deactivate']);

            // Amil profile (.prd/feature/05-amil-profile-personal-data.md). Tanpa delete.
            Route::get('/amils', [AmilController::class, 'index']);
            Route::post('/amils', [AmilController::class, 'store']);
            Route::get('/amils/{amil}', [AmilController::class, 'show']);
            Route::patch('/amils/{amil}', [AmilController::class, 'update']);

            Route::post('/amils/{amil}/addresses', [AmilAddressController::class, 'store']);
            Route::patch('/amils/{amil}/addresses/{address}', [AmilAddressController::class, 'update']);
            Route::delete('/amils/{amil}/addresses/{address}', [AmilAddressController::class, 'destroy']);

            Route::post('/amils/{amil}/family-members', [AmilFamilyMemberController::class, 'store']);
            Route::patch('/amils/{amil}/family-members/{familyMember}', [AmilFamilyMemberController::class, 'update']);
            Route::delete('/amils/{amil}/family-members/{familyMember}', [AmilFamilyMemberController::class, 'destroy']);

            Route::post('/amils/{amil}/educations', [AmilEducationController::class, 'store']);
            Route::patch('/amils/{amil}/educations/{education}', [AmilEducationController::class, 'update']);
            Route::delete('/amils/{amil}/educations/{education}', [AmilEducationController::class, 'destroy']);

            Route::post('/amils/{amil}/certifications', [AmilCertificationController::class, 'store']);
            Route::patch('/amils/{amil}/certifications/{certification}', [AmilCertificationController::class, 'update']);
            Route::delete('/amils/{amil}/certifications/{certification}', [AmilCertificationController::class, 'destroy']);

            Route::post('/amils/{amil}/trainings', [AmilTrainingController::class, 'store']);
            Route::patch('/amils/{amil}/trainings/{training}', [AmilTrainingController::class, 'update']);
            Route::delete('/amils/{amil}/trainings/{training}', [AmilTrainingController::class, 'destroy']);

            Route::post('/amils/{amil}/documents', [AmilDocumentController::class, 'store']);
            Route::get('/amils/{amil}/documents/{document}/download', [AmilDocumentController::class, 'download']);
            Route::delete('/amils/{amil}/documents/{document}', [AmilDocumentController::class, 'destroy']);
            Route::post('/amils/{amil}/documents/{document}/set-as-avatar', [AmilDocumentController::class, 'setAsAvatar']);

            Route::post('/amils/{amil}/avatar', [AmilAvatarController::class, 'store']);

            // Membership (.prd/feature/06-membership.md).
            Route::post('/amils/{amil}/membership', [MembershipController::class, 'store']);
            Route::post('/amils/{amil}/membership/end', [MembershipController::class, 'end']);

            // Assignment (.prd/feature/07-assignment-context-switching.md).
            Route::get('/amils/{amil}/assignments', [AssignmentController::class, 'index']);
            Route::post('/amils/{amil}/assignments', [AssignmentController::class, 'store']);
            Route::post('/amils/{amil}/assignments/{assignment}/end', [AssignmentController::class, 'end']);
            Route::post('/amils/{amil}/assignments/{assignment}/set-primary', [AssignmentController::class, 'setPrimary']);
            Route::post('/amils/{amil}/assignments/{assignment}/change', [AssignmentController::class, 'change']);

            // Employment (.prd/feature/08-employment.md).
            Route::get('/amils/{amil}/employments', [EmploymentController::class, 'index']);
            Route::post('/amils/{amil}/employments', [EmploymentController::class, 'store']);
            Route::post('/amils/{amil}/employments/{employment}/end', [EmploymentController::class, 'end']);
        });
    });
