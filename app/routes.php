<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\BitstreamController;
use App\Controllers\CopyRequestController;
use App\Controllers\CrisController;
use App\Controllers\HelpController;
use App\Controllers\HierarchyController;
use App\Controllers\HomeController;
use App\Controllers\ItemController;
use App\Controllers\MyDspaceController;
use App\Controllers\OaiController;
use App\Controllers\SearchController;
use App\Controllers\StatisticsController;
use App\Controllers\SubmissionController;

/** @var \App\Core\Router $router */

// Public Discovery & Repository
$router->get('/', [HomeController::class, 'index']);
$router->get('/communities', [HierarchyController::class, 'index']);
$router->get('/communities/{id}', [HierarchyController::class, 'community']);
$router->get('/collections/{id}', [HierarchyController::class, 'collection']);

$router->get('/handle/{prefix}/{suffix}', [ItemController::class, 'byHandle']);
$router->get('/items/{id}', [ItemController::class, 'show']);
$router->get('/items/{id}/citation/{format}', [ItemController::class, 'downloadCitation']);

$router->get('/bitstream/{uuid}/view', [BitstreamController::class, 'view']);
$router->get('/bitstream/{uuid}/download', [BitstreamController::class, 'download']);

$router->get('/items/{id}/request-copy', [CopyRequestController::class, 'form']);
$router->post('/items/{id}/request-copy', [CopyRequestController::class, 'submit']);
$router->post('/copy-requests/{id}/decide', [CopyRequestController::class, 'decide']);

$router->get('/search', [SearchController::class, 'index']);
$router->get('/browse', [SearchController::class, 'browse']);
$router->get('/api/authorities', [SearchController::class, 'authoritiesApi']);

$router->get('/cris', [CrisController::class, 'index']);
$router->get('/statistics', [StatisticsController::class, 'index']);
$router->get('/guia', [HelpController::class, 'index']);
$router->get('/guia/manual.pdf', [HelpController::class, 'downloadPdf']);

$router->get('/auditoria', [AuditController::class, 'index']);
$router->get('/auditoria/export-csv', [AuditController::class, 'exportCsv']);

$router->get('/oai', [OaiController::class, 'handle']);
$router->post('/oai', [OaiController::class, 'handle']);
$router->get('/oai-explorer', [OaiController::class, 'explorer']);

// Authentication & Profile
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/profile', [AuthController::class, 'profile']);
$router->post('/profile', [AuthController::class, 'updateProfile']);

// Submission & Workflow (MyDSpace)
$router->get('/mydspace', [MyDspaceController::class, 'index']);
$router->post('/mydspace/cris-entity', [MyDspaceController::class, 'createOrUpdateCrisEntity']);
$router->post('/workflow/{id}/claim', [MyDspaceController::class, 'claim']);
$router->post('/workflow/{id}/release', [MyDspaceController::class, 'release']);
$router->post('/workflow/{id}/approve', [MyDspaceController::class, 'approve']);
$router->post('/workflow/{id}/return', [MyDspaceController::class, 'returnToAuthor']);
$router->post('/workflow/{id}/edit-metadata', [MyDspaceController::class, 'editMetadata']);

$router->get('/submit', [SubmissionController::class, 'selectCollection']);
$router->post('/submit/start', [SubmissionController::class, 'start']);
$router->get('/submit/{id}', [SubmissionController::class, 'wizard']);
$router->post('/submit/{id}/metadata', [SubmissionController::class, 'saveMetadata']);
$router->post('/submit/{id}/upload', [SubmissionController::class, 'uploadBitstream']);
$router->post('/submit/{id}/bitstream-delete', [SubmissionController::class, 'deleteBitstream']);
$router->post('/submit/{id}/deposit', [SubmissionController::class, 'deposit']);
$router->post('/submit/{id}/delete', [SubmissionController::class, 'deleteWorkspace']);

// Admin Console
$router->get('/admin', [AdminController::class, 'index']);
$router->post('/admin/settings', [AdminController::class, 'saveSettings']);
$router->get('/admin/hierarchy', [AdminController::class, 'hierarchy']);
$router->post('/admin/hierarchy/community', [AdminController::class, 'saveCommunity']);
$router->post('/admin/hierarchy/community-update', [AdminController::class, 'updateCommunity']);
$router->post('/admin/hierarchy/collection', [AdminController::class, 'saveCollection']);
$router->post('/admin/hierarchy/collection-update', [AdminController::class, 'updateCollection']);
$router->post('/admin/hierarchy/delete', [AdminController::class, 'deleteHierarchy']);

$router->get('/admin/academic-units', [AdminController::class, 'academicUnits']);
$router->post('/admin/academic-units/save', [AdminController::class, 'saveAcademicUnit']);
$router->post('/admin/academic-units/toggle', [AdminController::class, 'toggleAcademicUnit']);
$router->post('/admin/academic-units/delete', [AdminController::class, 'deleteAcademicUnit']);

$router->get('/admin/funders', [AdminController::class, 'funders']);
$router->post('/admin/funders/save', [AdminController::class, 'saveFunder']);
$router->post('/admin/funders/toggle', [AdminController::class, 'toggleFunder']);
$router->post('/admin/funders/delete', [AdminController::class, 'deleteFunder']);

$router->get('/admin/items', [AdminController::class, 'items']);
$router->get('/admin/items/{id}/edit', [AdminController::class, 'editItem']);
$router->post('/admin/items/{id}/edit', [AdminController::class, 'saveItemDetails']);
$router->post('/admin/items/{id}/bitstream-upload', [AdminController::class, 'uploadItemBitstream']);
$router->post('/admin/items/{id}/bitstream-delete', [AdminController::class, 'deleteItemBitstream']);
$router->post('/admin/items/{id}/unmap-collection', [AdminController::class, 'unmapCollection']);
$router->post('/admin/items/update', [AdminController::class, 'updateItem']);
$router->post('/admin/items/map-collection', [AdminController::class, 'mapCollection']);
$router->post('/admin/items/expunge', [AdminController::class, 'expungeItem']);

$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/save', [AdminController::class, 'saveUser']);
$router->post('/admin/users/delete', [AdminController::class, 'deleteUser']);
$router->post('/admin/users/toggle', [AdminController::class, 'toggleUser']);
$router->post('/admin/users/group', [AdminController::class, 'updateGroup']);
$router->post('/admin/users/group-save', [AdminController::class, 'saveGroupDefinition']);
$router->post('/admin/users/group-delete', [AdminController::class, 'deleteGroupDefinition']);

$router->get('/admin/registries', [AdminController::class, 'registries']);
$router->post('/admin/registries/field', [AdminController::class, 'addField']);
$router->post('/admin/registries/field-update', [AdminController::class, 'updateField']);
$router->post('/admin/registries/field-delete', [AdminController::class, 'deleteField']);
$router->post('/admin/registries/authority', [AdminController::class, 'addAuthority']);
$router->post('/admin/registries/authority-update', [AdminController::class, 'updateAuthority']);
$router->post('/admin/registries/authority-delete', [AdminController::class, 'deleteAuthority']);

$router->get('/admin/batch', [AdminController::class, 'batch']);
$router->get('/admin/batch/export', [AdminController::class, 'batchExport']);
$router->post('/admin/batch/import', [AdminController::class, 'batchImport']);
$router->get('/admin/csv/{entity}/export', [AdminController::class, 'exportEntityCsv']);
$router->post('/admin/csv/{entity}/import', [AdminController::class, 'importEntityCsv']);

$router->get('/admin/curation', [AdminController::class, 'curation']);
$router->post('/admin/curation/checksums', [AdminController::class, 'runChecksums']);
$router->post('/admin/curation/reindex', [AdminController::class, 'runReindex']);
