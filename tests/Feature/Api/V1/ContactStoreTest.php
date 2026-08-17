<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_can_be_created(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $tag1 = Tag::create([
            'name' => '質問',
        ]);

        $tag2 = Tag::create([
            'name' => '要望',
        ]);

        $payload = [
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'api-store@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'category_id' => $category->id,
            'detail' => 'API作成Featureテスト',
            'tag_ids' => [$tag1->id, $tag2->id],
        ];

        $response = $this->postJson('/api/v1/contacts', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonCount(2, 'data.tags');

        $contact = Contact::where('email', 'api-store@example.com')->first();

        $this->assertNotNull($contact);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'email' => 'api-store@example.com',
            'category_id' => $category->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag1->id,
        ]);

        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tag2->id,
        ]);
    }

    public function test_invalid_contact_returns_422(): void
    {
        $response = $this->postJson('/api/v1/contacts', [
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
