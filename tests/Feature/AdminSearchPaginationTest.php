<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSearchPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function createContact(
        Category $category,
        string $firstName,
        string $lastName,
        int $gender,
        string $email
    ): Contact {
        return Contact::create([
            'category_id' => $category->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'gender' => $gender,
            'email' => $email,
            'tel' => '09012345678',
            'address' => '東京都新宿区',
            'building' => null,
            'detail' => 'お問い合わせ内容です。',
        ]);
    }

    public function test_contacts_can_be_searched_by_keyword(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $this->createContact(
            $category,
            '太郎',
            '山田',
            1,
            'taro@example.com'
        );

        $this->createContact(
            $category,
            '花子',
            '佐藤',
            2,
            'hanako@example.com'
        );

        $response = $this->actingAs($user)
            ->get('/admin?keyword=山田');

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertDontSee('佐藤');
    }

    public function test_contacts_can_be_searched_by_gender(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $this->createContact(
            $category,
            '太郎',
            '山田',
            1,
            'taro@example.com'
        );

        $this->createContact(
            $category,
            '花子',
            '佐藤',
            2,
            'hanako@example.com'
        );

        $response = $this->actingAs($user)
            ->get('/admin?gender=1');

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertDontSee('佐藤');
    }

    public function test_contacts_can_be_searched_by_category(): void
    {
        $user = User::factory()->create();

        $category1 = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $category2 = Category::create([
            'content' => '商品の交換について',
        ]);

        $this->createContact(
            $category1,
            '太郎',
            '山田',
            1,
            'taro@example.com'
        );

        $this->createContact(
            $category2,
            '花子',
            '佐藤',
            2,
            'hanako@example.com'
        );

        $response = $this->actingAs($user)
            ->get('/admin?category_id='.$category1->id);

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertDontSee('佐藤');
    }

    public function test_contacts_can_be_searched_by_date(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $contact1 = $this->createContact(
            $category,
            '太郎',
            '山田',
            1,
            'taro@example.com'
        );

        $contact2 = $this->createContact(
            $category,
            '花子',
            '佐藤',
            2,
            'hanako@example.com'
        );

        $contact1->created_at = '2026-08-15 10:00:00';
        $contact1->save();

        $contact2->created_at = '2026-08-14 10:00:00';
        $contact2->save();

        $response = $this->actingAs($user)
            ->get('/admin?date=2026-08-15');

        $response->assertStatus(200);
        $response->assertSee('山田');
        $response->assertDontSee('佐藤');
    }

    public function test_contacts_are_paginated_seven_per_page(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        for ($i = 1; $i <= 8; $i++) {
            $this->createContact(
                $category,
                '太郎'.$i,
                '山田'.$i,
                1,
                'test'.$i.'@example.com'
            );
        }

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertViewHas('contacts', function ($contacts) {
            return $contacts->count() === 7
                && $contacts->perPage() === 7
                && $contacts->total() === 8;
        });
    }
}
