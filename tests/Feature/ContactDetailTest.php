<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_contact_detail(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $tag = Tag::create([
            'name' => '質問',
        ]);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '太郎',
            'last_name' => '山田',
            'gender' => 1,
            'email' => 'taro@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区',
            'building' => 'テストビル101',
            'detail' => 'お問い合わせ内容です。',
        ]);

        $contact->tags()->sync([
            $tag->id,
        ]);

        $response = $this->actingAs($user)
            ->get('/admin/contacts/'.$contact->id);

        $response->assertStatus(200);
        $response->assertViewIs('admin.show');
        $response->assertViewHas('contact');

        $response->assertSee('山田');
        $response->assertSee('太郎');
        $response->assertSee('taro@example.com');
        $response->assertSee('09012345678');
        $response->assertSee('東京都新宿区');
        $response->assertSee('お問い合わせ内容です。');
        $response->assertSee('商品のお届けについて');
        $response->assertSee('質問');
    }
}
