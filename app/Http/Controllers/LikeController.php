<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostLike;
use App\Models\Comment;
use App\Models\CommentLike;
use App\Models\AppNotification;

class LikeController extends Controller
{
    public function togglePostLike($postId)
    {
        $userId = auth()->id();
        $post = Post::findOrFail($postId);

        $like = PostLike::where('post_id', $postId)->where('user_id', $userId)->first();
        if ($like) {
            $like->delete();
            return response()->json(['liked' => false]);
        } else {
            PostLike::create(['post_id' => $postId, 'user_id' => $userId]);

            return response()->json(['liked' => true]);
        }
    }

    public function toggleCommentLike($commentId)
    {
        $userId = auth()->id();
        $comment = Comment::findOrFail($commentId);

        $like = CommentLike::where('comment_id', $commentId)->where('user_id', $userId)->first();
        if ($like) {
            $like->delete();
            return response()->json(['liked' => false]);
        } else {
            CommentLike::create(['comment_id' => $commentId, 'user_id' => $userId]);
            if ($comment->user_id != $userId) {
                AppNotification::create([
                    'user_id' => $comment->user_id,
                    'title' => 'Comment liked',
                    'body' => auth()->user()->name . ' liked your comment',
                    'type' => 'like',
                    'data' => ['comment_id' => $commentId, 'post_id' => $comment->post_id]
                ]);
            }
            return response()->json(['liked' => true]);
        }
    }
}
