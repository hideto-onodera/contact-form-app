<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_can_be_updated(): void
    {
        $category1 = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $category2 = Category::create([
            'content' => '商品の交換について',
        ]);

        $tag1 = Tag::create([
            'name' => '質問',
        ]);

        $tag2 = Tag::create([
            'name' => '要望',
        ]);

        $tag3 = Tag::create([
            'name' => '不具合報告',
        ]);

        $contact = Contact::create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'before@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => '更新前',
        ]);

        $contact->tags()->attach([$tag1->id, $tag2->id]);

        $payload = [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'after@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => '更新ビル202',
            'category_id' => $category2->id,
            'detail' => '更新後',
            'tag_ids' => [$tag2->id, $tag3->id],
        ];

        $response = $this->putJson("/api/v1/contacts/{$contact->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.email', 'after@example.com')
            ->assertJsonPath('data.category.id', $category2->id)
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'email' => 'after@example.com',
            'category_id' => $category2->id,
        ]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag2->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag3->id,
        ]);
    }

    public function test_nonexistent_contact_returns_404_json(): void
    {
        $response = $this->putJson('/api/v1/contacts/999999', [
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'after@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => null,
            'category_id' => 1,
            'detail' => '更新テスト',
            'tag_ids' => [],
        ]);

        $response->assertStatus(404)
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }

    public function test_invalid_contact_returns_422(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'before@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => '更新前',
        ]);

        $response = $this->putJson("/api/v1/contacts/{$contact->id}", [
            'first_name' => '',
            'last_name' => '',
            'gender' => 4,
            'email' => 'invalid-email',
            'tel' => '123-456-7890',
            'address' => '',
            'category_id' => 999999,
            'detail' => str_repeat('あ', 121),
            'tag_ids' => [999999],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors([
                'first_name',
                'last_name',
                'gender',
                'email',
                'tel',
                'address',
                'category_id',
                'detail',
                'tag_ids.0',
            ]);
    }
}
