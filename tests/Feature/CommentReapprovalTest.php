<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentReapprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_edited_rejected_comment_is_pending_again(): void
    {
        $author = User::factory()->create();
        $comment = Comment::create([
            'commentable_type' => User::class,
            'commentable_id' => $author->id,
            'user_id' => $author->id,
            'content' => 'Original rejected content',
            'is_active' => false,
            'approved_at' => now(),
            'rejection_reason' => 'x',
        ]);

        $this->actingAs($author)
            ->put(route('comments.update', $comment), ['content' => 'Edited content after rejection'])
            ->assertSessionHas('success');

        $this->assertTrue(Comment::pending()->whereKey($comment->id)->exists());
        $comment->refresh();
        $this->assertNull($comment->approved_at);
        $this->assertNull($comment->rejection_reason);
        $this->assertSame('Edited content after rejection', $comment->content);
    }
}
