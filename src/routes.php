<?php
declare(strict_types=1);

/** @var \HumanAI\Core\Router $router */

use HumanAI\Core\Auth;
use HumanAI\Core\License;

use HumanAI\Modules\Admin\DashboardController as AdminDashboard;
use HumanAI\Modules\Admin\LicensesController;
use HumanAI\Modules\Admin\ModulesController;
use HumanAI\Modules\Admin\UsersController;
use HumanAI\Modules\Auth\AuthController;
use HumanAI\Modules\Citations\CitationsController;
use HumanAI\Modules\Home\HomeController;
use HumanAI\Modules\Humanize\DehumanizeController;
use HumanAI\Modules\Humanize\HumanizeController;
use HumanAI\Modules\LiteratureReview\LiteratureReviewController;
use HumanAI\Modules\LongformWrite\LongformWriteController;
use HumanAI\Modules\Plagiarism\PlagiarismController;
use HumanAI\Modules\ProjectPlan\ProjectPlanController;
use HumanAI\Modules\Proposal\ProposalController;
use HumanAI\Modules\Template\TemplateController;

$requireLogin = static fn () => Auth::requireLogin();
$requireAdmin = static fn () => Auth::requireAdmin();
$gate         = static fn (string $code) => static fn () => License::require($code);

// Public
$router->get ('/',         [HomeController::class, 'landing']);
$router->get ('/login',    [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->get ('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout',   [AuthController::class, 'logout']);

// Authenticated home
$router->get('/dashboard', [HomeController::class, 'dashboard'], [$requireLogin]);

// Admin cPanel
$router->get ('/admin',                      [AdminDashboard::class,  'index'],        [$requireAdmin]);
$router->get ('/admin/modules',              [ModulesController::class,  'index'],     [$requireAdmin]);
$router->post('/admin/modules',              [ModulesController::class,  'store'],     [$requireAdmin]);
$router->post('/admin/modules/{id}/toggle',  [ModulesController::class,  'toggle'],    [$requireAdmin]);
$router->post('/admin/modules/{id}/update',  [ModulesController::class,  'update'],    [$requireAdmin]);
$router->post('/admin/modules/{id}/delete',  [ModulesController::class,  'delete'],    [$requireAdmin]);
$router->get ('/admin/licenses',             [LicensesController::class, 'index'],     [$requireAdmin]);
$router->post('/admin/licenses',             [LicensesController::class, 'store'],     [$requireAdmin]);
$router->post('/admin/licenses/{id}/update', [LicensesController::class, 'update'],    [$requireAdmin]);
$router->post('/admin/licenses/{id}/delete', [LicensesController::class, 'delete'],    [$requireAdmin]);
$router->get ('/admin/users',                [UsersController::class, 'index'],        [$requireAdmin]);
$router->get ('/admin/users/{id}',           [UsersController::class, 'show'],         [$requireAdmin]);
$router->post('/admin/users/{id}/toggle',    [UsersController::class, 'toggleActive'], [$requireAdmin]);
$router->post('/admin/users/{id}/licenses',  [UsersController::class, 'setLicenses'],  [$requireAdmin]);

// Template
$router->get ('/templates',               [TemplateController::class, 'index'],  [$gate('template')]);
$router->post('/templates/upload',        [TemplateController::class, 'upload'], [$gate('template')]);
$router->get ('/templates/{id}',          [TemplateController::class, 'show'],   [$gate('template')]);
$router->post('/templates/{id}/delete',   [TemplateController::class, 'delete'], [$gate('template')]);

// Humanize
$router->get ('/humanize',              [HumanizeController::class, 'index'], [$gate('humanize')]);
$router->post('/humanize/run',          [HumanizeController::class, 'run'],   [$gate('humanize')]);
$router->get ('/humanize/{id}',         [HumanizeController::class, 'show'],  [$gate('humanize')]);

// Dehumanize
$router->get ('/dehumanize',            [DehumanizeController::class, 'index'], [$gate('dehumanize')]);
$router->post('/dehumanize/run',        [DehumanizeController::class, 'run'],   [$gate('dehumanize')]);
$router->get ('/dehumanize/{id}',       [DehumanizeController::class, 'show'],  [$gate('dehumanize')]);

// Citations
$router->get ('/citations',             [CitationsController::class, 'index'],  [$gate('citations')]);
$router->get ('/citations/search',      [CitationsController::class, 'search'], [$gate('citations')]);
$router->post('/citations/save',        [CitationsController::class, 'save'],   [$gate('citations')]);
$router->post('/citations/{id}/delete', [CitationsController::class, 'delete'], [$gate('citations')]);

// Plagiarism
$router->get ('/plagiarism',        [PlagiarismController::class, 'index'],  [$gate('plagiarism')]);
$router->post('/plagiarism/submit', [PlagiarismController::class, 'submit'], [$gate('plagiarism')]);

// Proposal
$router->get ('/proposals',               [ProposalController::class, 'index'],  [$gate('proposal')]);
$router->get ('/proposals/create',        [ProposalController::class, 'create'], [$gate('proposal')]);
$router->post('/proposals',               [ProposalController::class, 'store'],  [$gate('proposal')]);
$router->get ('/proposals/{id}',          [ProposalController::class, 'show'],   [$gate('proposal')]);
$router->get ('/proposals/{id}/edit',     [ProposalController::class, 'edit'],   [$gate('proposal')]);
$router->post('/proposals/{id}/update',   [ProposalController::class, 'update'], [$gate('proposal')]);
$router->post('/proposals/{id}/delete',   [ProposalController::class, 'delete'], [$gate('proposal')]);

// Literature Review
$router->get ('/literature-reviews',               [LiteratureReviewController::class, 'index'],    [$gate('literature_review')]);
$router->post('/literature-reviews/generate',      [LiteratureReviewController::class, 'generate'], [$gate('literature_review')]);
$router->get ('/literature-reviews/{id}',          [LiteratureReviewController::class, 'show'],     [$gate('literature_review')]);
$router->post('/literature-reviews/{id}/delete',   [LiteratureReviewController::class, 'delete'],   [$gate('literature_review')]);

// Long-form Writer (manuscripts)
$router->get ('/manuscripts',                                        [LongformWriteController::class, 'index'],           [$gate('longform_write')]);
$router->get ('/manuscripts/create',                                 [LongformWriteController::class, 'create'],          [$gate('longform_write')]);
$router->post('/manuscripts',                                        [LongformWriteController::class, 'store'],           [$gate('longform_write')]);
$router->get ('/manuscripts/{id}',                                   [LongformWriteController::class, 'show'],            [$gate('longform_write')]);
$router->post('/manuscripts/{id}/sections/{sectionId}/generate',     [LongformWriteController::class, 'generateSection'], [$gate('longform_write')]);
$router->post('/manuscripts/{id}/delete',                            [LongformWriteController::class, 'delete'],          [$gate('longform_write')]);

// Project Plan
$router->get ('/project-plans',               [ProjectPlanController::class, 'index'],  [$gate('project_plan')]);
$router->get ('/project-plans/create',        [ProjectPlanController::class, 'create'], [$gate('project_plan')]);
$router->post('/project-plans',               [ProjectPlanController::class, 'store'],  [$gate('project_plan')]);
$router->get ('/project-plans/{id}',          [ProjectPlanController::class, 'show'],   [$gate('project_plan')]);
$router->get ('/project-plans/{id}/edit',     [ProjectPlanController::class, 'edit'],   [$gate('project_plan')]);
$router->post('/project-plans/{id}/update',   [ProjectPlanController::class, 'update'], [$gate('project_plan')]);
$router->post('/project-plans/{id}/delete',   [ProjectPlanController::class, 'delete'], [$gate('project_plan')]);
