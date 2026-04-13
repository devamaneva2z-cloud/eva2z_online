<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    /**
     * Add comment or reply
     */
    public function store(Request $request, $postId)
    {
        $request->validate([
            'comment'   => 'required|string',
            'parent_id' => 'nullable|exists:comments,id'
        ]);


        $post = Post::findOrFail($postId);

      if(!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        $parentId = null;
        if ($request->parent_id) {
            $parent = Comment::findOrFail($request->parent_id);

            // If replying to a reply ? attach to top-level comment
            $parentId = $parent->parent_id ?? $parent->id;
        }

        $comment = Comment::create([
            'post_id'   => $post->id,
            'user_id'   => auth()->id(),
            'parent_id' => $parentId,
            'comment'   => $request->comment,
        ]);

        return response()->json([
            'success' => true,
            'comment' => $comment->load('user')
        ], 201);
    }

   
      public function index($postId)
    {
        $userId = auth()->id();
        $comments = Comment::where('post_id', $postId)
            ->with('user:id,name,photo')
            ->withCount('likes')->withExists([
                'likes as liked' => function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                }
            ])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'total'   => $comments->count(), // ?? SAME as comment count
            'comments' => $comments
        ]);
    }

    /**
     * Edit comment
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'comment' => 'required|string'
        ]);

        $comment = Comment::findOrFail($id);
        $user = auth()->user();

        if ($comment->user_id !== $user->id && !($user->is_admin ?? false)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $comment->update([
            'comment' => $request->comment
        ]);

        return response()->json([
            'success' => true,
            'comment' => $comment
        ]);
    }

    /**
     * Delete comment
     */
    public function destroy($id)
    {
        $comment = Comment::findOrFail($id);
        $user = auth()->user();

        if ($comment->user_id !== $user->id && !($user->is_admin ?? false)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Comment deleted'
        ]);
    }
}
