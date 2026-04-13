<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Models\Post;
use App\Models\StoryView;
use App\Models\AppNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
     public function index(Request $request)
{
    try {
        $userId = auth()->id();

        // ? Protect server
        $perPage = min((int) $request->get('per_page', 15), 30);

        // ? Main query (fast)
        $posts = Post::query()
            ->select(['id', 'user_id', 'title', 'body', 'media', 'created_at'])
            ->where('type', 'post')
            ->with(['user:id,name,photo'])
            ->withCount(['comments', 'likes'])
            ->orderByDesc('id')
            ->paginate($perPage);

        // ? Liked post ids in ONE query
        $likedPostIds = DB::table('post_likes')
            ->where('user_id', $userId)
            ->whereIn('post_id', $posts->pluck('id'))
            ->pluck('post_id')
            ->flip(); // ? fast lookup

        // ? Transform safely (no crash if media is null)
        $posts->getCollection()->transform(function ($post) use ($likedPostIds) {
            return [
                'id' => $post->id,
                'user' => $post->user,
                'title' => $post->title,
                'body' => $post->body,
                'comments_count' => $post->comments_count,
                'likes_count' => $post->likes_count,
                'liked' => isset($likedPostIds[$post->id]),
                'media_urls' => collect($post->media ?? [])
                    ->map(fn ($m) => Storage::url($m)),
                'created_at' => $post->created_at,
            ];
        });

        return response()->json($posts);

    } catch (\Throwable $e) {
        \Log::error('Post index failed', [
            'error' => $e->getMessage(),
            'line' => $e->getLine(),
            'file' => $e->getFile(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Server busy, please try again'
        ], 500);
    }
}


    // create post
    public function store(Request $req)
    {
        $req->validate([
            'title' => 'nullable|string|max:255',
            'body' => 'nullable|string',
            'media.*' => 'nullable|file|max:5120'
        ]);

        $media = [];
        if ($req->hasFile('media')) {
            foreach ($req->file('media') as $file) {
                $media[] = $file->store('post_media', 'public');
            }
        }

        $post = Post::create([
            'user_id' => auth()->id(),
            'title' => $req->title,
            'body' => $req->body,
            'media' => $media ?: null,
        ]);

        // detect mentions in body & notify mentioned users
        $this->notifyMentions($post, $req->body);

        return response()->json(['post' => $post], 201);
    }

    // show single post with comments
    public function show($id)
    {
        $post = Post::with(['user', 'comments.user', 'comments.replies.user'])->findOrFail($id);
        $post->media_urls = $post->media ? array_map(fn($m) => Storage::url($m), $post->media) : [];
        return response()->json($post);
    }

    // update post (owner only)
    public function update(Request $req, $id)
    {
        $post = Post::findOrFail($id);
        if ($post->user_id !== auth()->id()) return response()->json(['error' => 'Not authorized'], 403);

        $req->validate(['title' => 'nullable|string|max:255', 'body' => 'nullable|string', 'media.*' => 'nullable|file|max:5120', 'remove_media' => 'nullable|array']);

        // remove media if requested
        if ($req->has('remove_media')) {
            $remove = $req->remove_media;
            $current = $post->media ?: [];
            $remaining = array_values(array_diff($current, $remove));
            // delete removed files
            foreach ($remove as $p) {
                Storage::disk('public')->delete($p);
            }
            $post->media = $remaining ?: null;
        }

        // add new media
        if ($req->hasFile('media')) {
            $added = [];
            foreach ($req->file('media') as $f) $added[] = $f->store('post_media', 'public');
            $post->media = array_merge($post->media ?? [], $added);
        }

        $post->title = $req->title ?? $post->title;
        $post->body = $req->body ?? $post->body;
        $post->save();

        // mentions on update
        $this->notifyMentions($post, $post->body);

        return response()->json(['post' => $post]);
    }

    // delete post (owner or admin)
    public function destroy($id)
    {
        $post = Post::findOrFail($id);
        $user = auth()->user();
        // assume isAdmin() helper or role check; you can implement policy
        if ($post->user_id !== $user->id && !($user->is_admin ?? false)) {
            return response()->json(['error' => 'Not authorized'], 403);
        }

        // delete media files
        if ($post->media) foreach ($post->media as $p) Storage::disk('public')->delete($p);
        $post->delete();
        return response()->json(['success' => true]);
    }

   //story 
    public function createStory(Request $request)
    {
        $request->validate([
            'body' => 'nullable|string',
            'media' => 'required|array|max:3', // ? hard limit (important)
            'media.*' => 'file|max:5120'
        ]);

        $userId = auth()->id();
        $now = now();

        $rows = [];

        foreach ($request->file('media') as $file) {
            $path = $file->store('story_media', 'public');

            $rows[] = [
                'user_id' => $userId,
                'body' => $request->body,
                'media' => json_encode([$path]),
                'type' => 'story',
                'expires_at' => $now->copy()->addHours(24),
                'view_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        Post::insert($rows); // ? 1 query only (FAST)

        return response()->json([
            'success' => true,
            'message' => 'Story created',
            'count' => count($rows),
        ], 201);
    }

    public function stories(Request $request)
    {
        $authUserId = auth()->id();

        // ? hard limit (server protection)
        $limit = min((int) $request->get('limit', 100), 200);

        // ? fetch only required fields (FAST)
        $stories = Post::query()
            ->select(['id', 'user_id', 'media', 'created_at', 'expires_at', 'view_count'])
            ->with('user:id,name,photo')
            ->where('type', 'story')
            ->where('expires_at', '>', now())
            ->orderByDesc('id')     // ? fastest sorting
            ->limit($limit)         // ? prevent overload
            ->get();

        // ? group by user_id (instagram style)
        $result = [];

        foreach ($stories->groupBy('user_id') as $userId => $userStories) {

            $user = $userStories->first()->user;

            $result[] = [
                'user' => [
                    'id' => $user->id,
                    'name' => ($user->id == $authUserId) ? 'You' : $user->name,
                    'photo' => $user->photo,
                ],
                'is_own_story' => ($user->id == $authUserId),
                'stories' => $userStories->map(function ($story) {
                    return [
                        'id' => $story->id,
                        'media_urls' => collect($story->media ?? [])
                            ->map(fn($m) => Storage::url($m)),
                        'view_count' => $story->view_count,
                        'created_at' => $story->created_at,
                        'expires_at' => $story->expires_at,
                    ];
                })->values(),
            ];
        }

        return response()->json([
            'success' => true,
            'total_users' => count($result),
            'data' => $result
        ]);
    }

    public function viewStory($id)
    {

        $story = Post::where('id', $id)
            ->where('type', 'story')
            ->where('expires_at', '>', now())
            ->firstOrFail();

        $userId = auth()->id();

        $alreadyViewed = StoryView::where('post_id', $story->id)
            ->where('user_id', $userId)
            ->exists();

        if (!$alreadyViewed) {
            StoryView::create([
                'post_id' => $story->id,
                'user_id' => $userId
            ]);

            $story->increment('view_count');
        }

        return response()->json([
            'story' => $story,
            'viewed' => true
        ]);
    }

    public function storyViewers($id)
    {
        $userId = auth()->id();

        // sirf story + owner check
        $story = Post::where('id', $id)
            ->where('type', 'story')
            ->firstOrFail();

        // sirf owner ko allow
        if ($story->user_id !== $userId) {
            return response()->json([
                'error' => 'Unauthorized'
            ], 403);
        }

        // viewers list
        $viewers = StoryView::with('user:id,name,photo')
            ->where('post_id', $story->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'story_id' => $story->id,
            'total_views' => $viewers->count(),
            'viewers' => $viewers
        ]);
    }

    protected function notifyMentions(Post $post, $text)
    {
        if (!$text) return;
        preg_match_all('/@([\w\-\.]+)/', $text, $m);
        if (empty($m[1])) return;
        foreach ($m[1] as $username) {
            $user = \App\Models\User::where('username', $username)->first();
            if ($user && $user->id !== $post->user_id) {
                AppNotification::create([
                    'user_id' => $user->id,
                    'title' => 'You were mentioned',
                    'body' => auth()->user()->name . " mentioned you in a post",
                    'type' => 'mention',
                    'data' => ['post_id' => $post->id]
                ]);
            }
        }
    }
}
