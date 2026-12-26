<?php

use App\Http\Controllers\Admin\ImageUploadController;
use App\Http\Controllers\BlogPostCardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SeoController;
use App\Livewire\Admin\BlogEngagement;
use App\Livewire\Admin\BlogPostForm;
use App\Livewire\Admin\BlogPostList;
use App\Livewire\Admin\BlogPostPreview;
use App\Livewire\Admin\ContactMessageList;
use App\Livewire\Admin\ImageConverter;
use App\Livewire\Admin\ImageList;
use App\Livewire\Admin\NewsletterSubscriberList;
use App\Livewire\Admin\NowPageEditor;
use App\Livewire\Admin\ProjectForm;
use App\Livewire\Admin\ProjectList;
use App\Livewire\Admin\SeriesForm;
use App\Livewire\Admin\SeriesList;
use App\Livewire\Admin\ToolForm;
use App\Livewire\Admin\ToolList;
use App\Livewire\Blog;
use App\Livewire\BlogPost;
use App\Livewire\BlogSeries;
use App\Livewire\Contact;
use App\Livewire\Home;
use App\Livewire\Now;
use App\Livewire\PrivacyPolicy;
use App\Livewire\Projects;
use App\Livewire\Settings\Appearance;
use App\Livewire\Settings\Newsletter;
use App\Livewire\Settings\Password;
use App\Livewire\Settings\Profile;
use App\Livewire\Tools;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/feed', [SeoController::class, 'feed'])->name('feed');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/', Home::class)->name('home');
Route::get('/blog', Blog::class)->name('blog');
Route::get('/blog/series/{series:slug}', BlogSeries::class)->name('blog.series');
Route::get('/blog/{post:slug}', BlogPost::class)->name('blog.post');
Route::get('/blog/{post:slug}/card.jpg', BlogPostCardController::class)->name('blog.post.card');
Route::get('/contact', Contact::class)->name('contact');
Route::get('/now', Now::class)->name('now');
Route::redirect('/brag', '/now');
Route::get('/projects', Projects::class)->name('projects');
Route::get('/tools', Tools::class)->name('tools');

Route::livewire('/run-tools', 'pages::run-tools.page')->name('run-tools');
Route::livewire('/run-tools/race-time-predictor', 'pages::run-tools.race-time-predictor')->name('run-tools.race-time-predictor');
Route::livewire('/run-tools/split-planner', 'pages::run-tools.split-planner')->name('run-tools.split-planner');

Route::get('/privacy-policy', PrivacyPolicy::class)->name('privacy-policy');

// Email management routes
Route::get('/emails/unsubscribe', [EmailController::class, 'unsubscribe'])->name('emails.unsubscribe');
// One-click unsubscribe (RFC 8058): mail clients POST to the List-Unsubscribe URL, without a CSRF token.
Route::post('/emails/unsubscribe', [EmailController::class, 'oneClickUnsubscribe'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('emails.unsubscribe.one-click');
Route::get('/newsletter/confirm/{subscriber}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');

// Admin routes (protected)
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/blog', BlogPostList::class)->name('blog.index');
    Route::get('/blog/create', BlogPostForm::class)->name('blog.create');
    Route::get('/blog/{postId}/edit', BlogPostForm::class)->name('blog.edit');
    Route::get('/blog/{postId}/preview', BlogPostPreview::class)->name('blog.preview');
    Route::get('/blog-engagement', BlogEngagement::class)->name('blog-engagement.index');

    Route::get('/projects', ProjectList::class)->name('projects.index');
    Route::get('/projects/create', ProjectForm::class)->name('projects.create');
    Route::get('/projects/{projectId}/edit', ProjectForm::class)->name('projects.edit');

    Route::get('/tools', ToolList::class)->name('tools.index');
    Route::get('/tools/create', ToolForm::class)->name('tools.create');
    Route::get('/tools/{toolId}/edit', ToolForm::class)->name('tools.edit');

    Route::get('/series', SeriesList::class)->name('series.index');
    Route::get('/series/create', SeriesForm::class)->name('series.create');
    Route::get('/series/{seriesId}/edit', SeriesForm::class)->name('series.edit');

    Route::get('/now', NowPageEditor::class)->name('now.edit');

    Route::get('/contact-messages', ContactMessageList::class)->name('contact-messages.index');

    Route::get('/newsletter-subscribers', NewsletterSubscriberList::class)->name('newsletter-subscribers.index');
    Route::get('/newsletter-subscribers/export', [EmailController::class, 'exportActiveSubscribers'])->name('newsletter-subscribers.export');

    Route::get('/image-converter', ImageConverter::class)->name('image-converter');

    Route::get('/images', ImageList::class)->name('images.index');
    Route::post('/images/upload', [ImageUploadController::class, 'store'])->name('images.upload');
});

// Auth routes
Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::redirect('settings', 'settings/profile');
    Route::get('settings/profile', Profile::class)->name('settings.profile');
    Route::get('settings/password', Password::class)->name('settings.password');
    Route::get('settings/appearance', Appearance::class)->name('settings.appearance');
    Route::get('settings/newsletter', Newsletter::class)->name('settings.newsletter');
});

require __DIR__.'/auth.php';
