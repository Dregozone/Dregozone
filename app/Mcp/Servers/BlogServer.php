<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Blog\AttachHeaderImage;
use App\Mcp\Tools\Blog\CreateBlogDraft;
use App\Mcp\Tools\Blog\CreateSeries;
use App\Mcp\Tools\Blog\GetBlogPost;
use App\Mcp\Tools\Blog\GetSeries;
use App\Mcp\Tools\Blog\ListBlogPosts;
use App\Mcp\Tools\Blog\ListLibraryImages;
use App\Mcp\Tools\Blog\ListSeries;
use App\Mcp\Tools\Blog\PublishBlogPost;
use App\Mcp\Tools\Blog\ReorderSeries;
use App\Mcp\Tools\Blog\SetPostSeries;
use App\Mcp\Tools\Blog\UpdateBlogDraft;
use App\Mcp\Tools\Blog\UpdateSeries;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Dregozone Blog')]
#[Version('1.1.0')]
#[Instructions(<<<'TEXT'
Manage blog posts on dregozone.com. Posts are HTML, rendered inside the site's prose styles.
Write and revise drafts freely with create-blog-draft and update-blog-draft; send the admin preview_url so the person can check a draft.
Header images come from the admin image library: find one with list-library-images, then attach-header-image.
Inline images and video are static files under /images/blog/<post>/ and /videos/blog/, committed to the site's repository; reference them by those paths in the HTML.
Series group posts into a numbered run with a series box and previous/next links on each live part: list-series and get-series to read them, create-series and update-series to make and rename them, set-post-series to add, move or remove a post (or series_id on create-blog-draft and update-blog-draft), reorder-series to renumber all parts at once. A series and its parts only show publicly once a part is live. Changing a published post's series, or renumbering it, needs confirm: true, given only when the person asked for it.
Publishing makes a post public: call publish-blog-post only when the person has explicitly asked to publish that post, with confirm: true. Posts and series can't be deleted, and posts can't be unpublished, here.
TEXT)]
class BlogServer extends Server
{
    /** The Sanctum token ability a token needs to reach this server. */
    public const TOKEN_ABILITY = 'blog:mcp';

    protected array $tools = [
        ListBlogPosts::class,
        GetBlogPost::class,
        CreateBlogDraft::class,
        UpdateBlogDraft::class,
        ListLibraryImages::class,
        AttachHeaderImage::class,
        PublishBlogPost::class,
        ListSeries::class,
        GetSeries::class,
        CreateSeries::class,
        UpdateSeries::class,
        SetPostSeries::class,
        ReorderSeries::class,
    ];
}
