<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_contacts_are_returned_as_json(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => 'テストお問い合わせ',
        ]);

        $response = $this->getJson('/api/v1/contacts');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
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
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ]);
    }

    public function test_contacts_can_be_searched_by_keyword(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => '検索対象',
        ]);

        Contact::create([
            'category_id' => $category->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => null,
            'detail' => '検索対象外',
        ]);

        $response = $this->getJson('/api/v1/contacts?keyword=山田');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.first_name', '山田');
    }

    public function test_contacts_can_be_searched_by_gender(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => '男性のお問い合わせ',
        ]);

        Contact::create([
            'category_id' => $category->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => null,
            'detail' => '女性のお問い合わせ',
        ]);

        $response = $this->getJson('/api/v1/contacts?gender=2');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.gender', 2)
            ->assertJsonPath('data.0.email', 'sato@example.com');
    }

    public function test_contacts_can_be_searched_by_category(): void
    {
        $category1 = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $category2 = Category::create([
            'content' => '商品の交換について',
        ]);

        Contact::create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => 'カテゴリ1',
        ]);

        Contact::create([
            'category_id' => $category2->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => null,
            'detail' => 'カテゴリ2',
        ]);

        $response = $this->getJson(
            '/api/v1/contacts?category_id='.$category2->id
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'sato@example.com');
    }

    public function test_contacts_can_be_searched_by_date(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact1 = Contact::create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区1-2-3',
            'building' => null,
            'detail' => '8月18日',
        ]);

        $contact1->created_at = '2026-08-18 10:00:00';
        $contact1->save();

        $contact2 = Contact::create([
            'category_id' => $category->id,
            'first_name' => '佐藤',
            'last_name' => '花子',
            'gender' => 2,
            'email' => 'sato@example.com',
            'tel' => '09012345678',
            'address' => '東京都新宿区4-5-6',
            'building' => null,
            'detail' => '8月19日',
        ]);

        $contact2->created_at = '2026-08-19 10:00:00';
        $contact2->save();

        $response = $this->getJson('/api/v1/contacts?date=2026-08-19');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'sato@example.com');
    }

    public function test_contacts_are_paginated(): void
    {
        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            Contact::create([
                'category_id' => $category->id,
                'first_name' => 'テスト'.$i,
                'last_name' => '利用者',
                'gender' => 1,
                'email' => "test{$i}@example.com",
                'tel' => '08012345678',
                'address' => '東京都渋谷区1-2-3',
                'building' => null,
                'detail' => 'ページネーションテスト',
            ]);
        }

        $response = $this->getJson('/api/v1/contacts?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 6);
    }

    public function test_invalid_filter_returns_422(): void
    {
        $response = $this->getJson('/api/v1/contacts?gender=4');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['gender']);
    }
}
