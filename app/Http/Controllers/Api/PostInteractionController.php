<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostInteractionController extends Controller
{
    private function post($id)
    {
        return DB::table('feed_posts')->where('id', $id)->first();
    }

    private function notFound()
    {
        return response()->json(['success' => false, 'message' => 'Postingan tidak ditemukan.'], 404);
    }

    public function like(Request $request, $id)
    {
        $post = $this->post($id);
        if (!$post) return $this->notFound();
        $me = $request->user();

        $q = DB::table('post_likes')->where('user_id', $me->id)->where('feed_post_id', $id);
        if ($q->exists()) {
            $q->delete();
            $liked = false;
        } else {
            DB::table('post_likes')->insert([
                'user_id' => $me->id, 'feed_post_id' => $id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if ((int) $post->user_id !== (int) $me->id) {
                AccountApiController::notify((int) $post->user_id, 'Postinganmu disukai', $me->name . ' menyukai postinganmu.');
            }
            $liked = true;
        }

        return response()->json(['success' => true, 'data' => [
            'is_liked' => $liked,
            'likes_count' => DB::table('post_likes')->where('feed_post_id', $id)->count(),
        ]]);
    }

    public function bookmark(Request $request, $id)
    {
        if (!$this->post($id)) return $this->notFound();
        $me = $request->user();

        $q = DB::table('post_bookmarks')->where('user_id', $me->id)->where('feed_post_id', $id);
        if ($q->exists()) {
            $q->delete();
            $saved = false;
        } else {
            DB::table('post_bookmarks')->insert([
                'user_id' => $me->id, 'feed_post_id' => $id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $saved = true;
        }

        return response()->json(['success' => true, 'data' => ['is_bookmarked' => $saved]]);
    }

    public function share(Request $request, $id)
    {
        $post = DB::table('feed_posts as fp')
            ->leftJoin('buku as b', 'b.id_buku', '=', 'fp.book_id')
            ->where('fp.id', $id)
            ->select('fp.caption', 'fp.shares_count', 'b.book_name')
            ->first();
        if (!$post) return $this->notFound();

        DB::table('feed_posts')->where('id', $id)->increment('shares_count');

        $text = '"' . ($post->caption ?? '') . '"' . ($post->book_name ? ' — ' . $post->book_name : '') . ' (via TaleMark)';

        return response()->json(['success' => true, 'data' => [
            'share_text' => $text,
            'shares_count' => (int) $post->shares_count + 1,
        ]]);
    }

    public function comments($id)
    {
        if (!$this->post($id)) return $this->notFound();

        $rows = DB::table('post_comments as c')
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->where('c.feed_post_id', $id)
            ->orderBy('c.created_at')
            ->select('c.id', 'c.body', 'c.created_at', 'u.name')
            ->get();

        return response()->json(['success' => true, 'data' => $rows->map(fn ($c) => [
            'id' => (int) $c->id,
            'body' => $c->body,
            'time_ago' => Carbon::parse($c->created_at)->locale('id')->diffForHumans(),
            'user' => [
                'name' => $c->name,
                'initial' => mb_strtoupper(mb_substr(trim($c->name ?: 'U'), 0, 1)),
            ],
        ])->values()]);
    }

    public function addComment(Request $request, $id)
    {
        $post = $this->post($id);
        if (!$post) return $this->notFound();
        $me = $request->user();

        $data = $request->validate(['body' => 'required|string|max:1000']);

        DB::table('post_comments')->insert([
            'feed_post_id' => $id,
            'user_id' => $me->id,
            'parent_id' => null,
            'body' => trim($data['body']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ((int) $post->user_id !== (int) $me->id) {
            AccountApiController::notify((int) $post->user_id, 'Komentar baru', $me->name . ' mengomentari postinganmu.');
        }

        return response()->json([
            'success' => true,
            'meta' => ['comments_count' => DB::table('post_comments')->where('feed_post_id', $id)->count()],
        ], 201);
    }
}