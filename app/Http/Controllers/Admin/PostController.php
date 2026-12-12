<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin → News & Blog: publish, edit and delete articles for /news and /blogs. */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), [Post::NEWS, Post::BLOG], true) ? $request->query('type') : null;

        return view('admin.posts.index', [
            'posts' => Post::query()->with('translations')->when($type, fn ($q) => $q->where('type', $type))->orderByDesc('published_at')->orderByDesc('id')->paginate(20)->withQueryString(),
            'type' => $type,
        ]);
    }

    public function create(Request $request): View
    {
        $post = new Post(['type' => $request->query('type') === Post::NEWS ? Post::NEWS : Post::BLOG, 'is_published' => true, 'author_name' => setting('store_name', 'LAX Jewellers')]);
        $post->published_at = now();

        return view('admin.posts.form', ['post' => $post, 'categories' => $this->categories()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Post::uniqueSlug($data['type'], ($data['slug'] ?? null) ?: $data['title']);
        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('posts', 'public');
        }

        $post = Post::create($data);
        $this->saveTranslation($post, $request);

        return redirect()->route('admin.posts.index', ['type' => $post->type])->with('success', 'Article saved.');
    }

    public function edit(Post $post): View
    {
        $post->load('translations');

        return view('admin.posts.form', ['post' => $post, 'categories' => $this->categories()]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Post::uniqueSlug($data['type'], ($data['slug'] ?? null) ?: $data['title'], $post->id);

        if ($request->hasFile('image_file')) {
            $data['image'] = $request->file('image_file')->store('posts', 'public');
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        } else {
            unset($data['image']);
        }
        if (array_key_exists('image', $data) && $data['image'] !== $post->image) {
            $this->deleteLocalFile($post->image);
        }

        $post->update($data);
        $this->saveTranslation($post, $request);

        return redirect()->route('admin.posts.index', ['type' => $post->type])->with('success', 'Article updated.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->deleteLocalFile($post->image);
        $post->delete();

        return redirect()->route('admin.posts.index', ['type' => $post->type])->with('success', 'Article deleted.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'in:news,blog'],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:400'],
            'body' => ['required', 'string', 'max:100000'],
            'image' => ['nullable', 'url', 'max:500'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'author_name' => ['required', 'string', 'max:120'],
            'author_role' => ['nullable', 'string', 'max:120'],
            'published_at' => ['nullable', 'date'],
            // Roman Urdu version (Gold information only). Title and text go together; everything else is optional.
            'ur_title' => ['nullable', 'string', 'max:160', 'required_with:ur_body'],
            'ur_body' => ['nullable', 'string', 'max:100000', 'required_with:ur_title'],
            'ur_excerpt' => ['nullable', 'string', 'max:400'],
            'ur_category' => ['nullable', 'string', 'max:80'],
            'ur_meta_title' => ['nullable', 'string', 'max:70'],
            'ur_meta_description' => ['nullable', 'string', 'max:320'],
            'ur_image_alt' => ['nullable', 'string', 'max:255'],
            'ur_is_published' => ['nullable', 'boolean'],
        ] + \App\Support\SeoFields::rules());

        $data = \App\Support\SeoFields::clean($request, $data);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = ! empty($data['published_at']) ? $data['published_at'] : now();
        $data['image'] = $data['image'] ?? null;
        unset($data['image_file']);
        foreach (['ur_title', 'ur_body', 'ur_excerpt', 'ur_category', 'ur_meta_title', 'ur_meta_description', 'ur_image_alt', 'ur_is_published'] as $key) {
            unset($data[$key]); // these belong to the translation, not the article
        }

        return $data;
    }

    /**
     * The Roman Urdu version of a Gold information article, kept in its own row linked to the article. Saving the English side never
     * touches it, and saving it never touches the English side. Empty fields leave an existing translation as it is; use the Published
     * box to take it offline.
     */
    protected function saveTranslation(Post $post, Request $request): void
    {
        if ($post->type !== Post::BLOG) {
            return;
        }
        $existing = $post->translations()->where('locale', 'ur')->first();
        $title = trim((string) $request->input('ur_title'));
        $body = trim((string) $request->input('ur_body'));
        $clean = fn (string $key) => trim((string) $request->input($key)) !== '' ? trim((string) $request->input($key)) : null;

        if ($title === '' || $body === '') {
            if ($existing) {
                $existing->update(['is_published' => $request->boolean('ur_is_published')]);
            }

            return;
        }

        $fields = [
            'title' => $title, 'body' => $request->input('ur_body'), 'excerpt' => $clean('ur_excerpt'), 'category' => $clean('ur_category'),
            'meta_title' => $clean('ur_meta_title'), 'meta_description' => $clean('ur_meta_description'), 'image_alt' => $clean('ur_image_alt'),
            'is_published' => $request->boolean('ur_is_published'),
        ];
        $existing ? $existing->update($fields) : $post->translations()->create(['locale' => 'ur'] + $fields);
    }

    /** Existing categories, offered as suggestions in the form. */
    protected function categories(): array
    {
        return Post::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all();
    }

    protected function deleteLocalFile(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}