<?php

namespace App\Mcp\Tools\Blog;

use App\Models\BlogPost;
use App\Models\UploadedImage;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Add an image to the admin image library, and optionally make it a draft\'s header image in the same call. Give path for an image already on the site under /images/blog/ (cheapest: the server reads the file), or image_base64 for a small image (base64 or a data: URI). JPEG, PNG, WebP or GIF, up to 2 MB. Only adds: it never replaces or deletes an image.')]
class AddLibraryImage extends AdminTool
{
    /** The same limit as the admin upload form. */
    public const MAX_BYTES = 2 * 1024 * 1024;

    public const MAX_SIDE = 8000;

    /** The only folder path may read from, under public/. */
    public const PATH_ROOT = 'images/blog';

    /** @var array<int, string> */
    private const ALLOWED_TYPES = [IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_PNG => 'image/png', IMAGETYPE_WEBP => 'image/webp', IMAGETYPE_GIF => 'image/gif'];

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'path' => ['required_without:image_base64', 'prohibits:image_base64', 'nullable', 'string', 'max:500'],
            'image_base64' => ['required_without:path', 'nullable', 'string'],
            'attach_to_post_id' => ['nullable', 'integer'],
        ], [
            'path.required_without' => 'Give path (an image under /images/blog/) or image_base64.',
            'image_base64.required_without' => 'Give path (an image under /images/blog/) or image_base64.',
            'path.prohibits' => 'Give path or image_base64, not both.',
        ]);

        $post = null;

        if (isset($validated['attach_to_post_id'])) {
            $post = BlogPost::find($validated['attach_to_post_id']);

            if (! $post) {
                return Response::error('No blog post found with that id. Nothing was added.');
            }

            if ($post->isLive()) {
                return Response::error('This post is live. Only drafts and scheduled posts can have their header set with this tool: change live posts in the admin. Nothing was added.');
            }
        }

        $bytes = isset($validated['path'])
            ? $this->readSitePath($validated['path'])
            : $this->decodeBase64($validated['image_base64']);

        if (is_array($bytes)) {
            return Response::error($bytes['error']);
        }

        if (strlen($bytes) > self::MAX_BYTES) {
            return Response::error('The image is over 2 MB. Compress it first (for example with squoosh.app). Nothing was added.');
        }

        $size = @getimagesizefromstring($bytes);
        $mime = $size !== false ? (self::ALLOWED_TYPES[$size[2]] ?? null) : null;

        if ($mime === null) {
            return Response::error('That isn\'t a JPEG, PNG, WebP or GIF image. (SVG isn\'t accepted.) Nothing was added.');
        }

        if ($size[0] < 1 || $size[1] < 1 || $size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE) {
            return Response::error('The image must be between 1 and '.self::MAX_SIDE.' pixels on each side. Nothing was added.');
        }

        $image = UploadedImage::create([
            'name' => trim($validated['name']),
            'imageable_type' => 'library',
            'imageable_id' => 0,
            'base64_data' => 'data:'.$mime.';base64,'.base64_encode($bytes),
        ]);

        if ($post) {
            $post->image_id = $image->id;
            $post->save();
        }

        $suitable = $image->isSuitableForSocialCard();

        return Response::json(array_filter([
            'image' => [
                'id' => $image->id,
                'name' => $image->name,
                'mime' => $mime,
                'width' => $size[0],
                'height' => $size[1],
                'bytes' => strlen($bytes),
                'suitable_for_social_card' => $suitable,
            ],
            'note' => $suitable ? null : 'This image is too small or too tall for a link preview card (it needs at least '.UploadedImage::SOCIAL_CARD_MIN_WIDTH.'×'.UploadedImage::SOCIAL_CARD_MIN_HEIGHT.' and a landscape shape), so shared links will show no picture.',
            'post' => $post ? PostPresenter::full($post->refresh()) : null,
        ], fn ($value) => $value !== null));
    }

    /**
     * Read a file under public/images/blog/, refusing anything that resolves outside it.
     *
     * @return string|array{error: string}
     */
    private function readSitePath(string $path): string|array
    {
        $root = realpath(public_path(self::PATH_ROOT));
        $relative = ltrim(str_replace('\\', '/', (string) parse_url($path, PHP_URL_PATH)), '/');
        $full = $relative === '' ? false : realpath(public_path($relative));

        if ($root === false || $full === false || ! is_file($full) || ! str_starts_with($full, $root.DIRECTORY_SEPARATOR)) {
            return ['error' => 'path must be an image file on the site under /'.self::PATH_ROOT.'/, such as /images/blog/my-post/header.jpg. Images committed there arrive with the next deploy. Nothing was added.'];
        }

        if (filesize($full) > self::MAX_BYTES) {
            return ['error' => 'The image is over 2 MB. Compress it first (for example with squoosh.app). Nothing was added.'];
        }

        return (string) file_get_contents($full);
    }

    /**
     * @return string|array{error: string}
     */
    private function decodeBase64(string $data): string|array
    {
        $data = preg_replace('/^data:[^,]*,/', '', trim($data));
        $data = preg_replace('/\s+/', '', (string) $data);

        if (strlen((string) $data) > (int) ceil(self::MAX_BYTES * 4 / 3) + 4) {
            return ['error' => 'The image is over 2 MB. Compress it first (for example with squoosh.app). Nothing was added.'];
        }

        $bytes = base64_decode((string) $data, true);

        if ($bytes === false || $bytes === '') {
            return ['error' => 'image_base64 isn\'t valid base64. Nothing was added.'];
        }

        return $bytes;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('A name for the image in the library, such as "email-app-part-2".')->required(),
            'path' => $schema->string()->description('An image already on the site, under /images/blog/ (for example /images/blog/email-app/header.jpg). Give this or image_base64.'),
            'image_base64' => $schema->string()->description('The image as base64, or as a data: URI. Give this or path.'),
            'attach_to_post_id' => $schema->integer()->description('A draft or scheduled post to make this image the header of.'),
        ];
    }
}
