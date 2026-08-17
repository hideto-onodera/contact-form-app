<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_detail_is_returned_as_json(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => 'テストマンション101',
            'detail' => '詳細APIテスト',
        ]);

        $response = $this->getJson("/api/v1/contacts/{$contact->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'category',
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'tel',
                    'address',
                    'building',
                    'detail',
                    'tags',
                    'created_at',
                    'updated_at',
                ],
            ]);
    }

    public function test_nonexistent_contact_returns_404_json(): void
    {
        $response = $this->getJson('/api/v1/contacts/999999');

        $response->assertStatus(404)
            ->assertExactJson([
                'error' => 'お問い合わせが見つかりませんでした。',
            ]);
    }
}
