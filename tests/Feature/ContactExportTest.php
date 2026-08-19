<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactExportTest extends TestCase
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

    public function test_authenticated_admin_can_download_filtered_csv(): void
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
            ->get('/contacts/export?gender=1');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('山田', $content);
        $this->assertStringNotContainsString('佐藤', $content);
    }

    public function test_contacts_can_be_exported_by_keyword(): void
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
            ->get('/contacts/export?keyword=山田');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('山田', $content);
        $this->assertStringNotContainsString('佐藤', $content);
    }

    public function test_contacts_can_be_exported_by_category(): void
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
            ->get('/contacts/export?category_id='.$category2->id);

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('佐藤', $content);
        $this->assertStringNotContainsString('山田', $content);
    }

    public function test_contacts_can_be_exported_by_date(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $olderContact = $this->createContact(
            $category,
            '太郎',
            '山田',
            1,
            'older@example.com'
        );

        $newerContact = $this->createContact(
            $category,
            '花子',
            '佐藤',
            2,
            'newer@example.com'
        );

        $olderContact->created_at = '2026-08-18 10:00:00';
        $olderContact->save();

        $newerContact->created_at = '2026-08-19 10:00:00';
        $newerContact->save();

        $response = $this->actingAs($user)
            ->get('/contacts/export?date=2026-08-19');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('newer@example.com', $content);
        $this->assertStringNotContainsString('older@example.com', $content);
    }

    public function test_contacts_are_exported_in_latest_order_without_filters(): void
    {
        $user = User::factory()->create();

        $category = Category::create([
            'content' => '商品のお届けについて',
        ]);

        $olderContact = $this->createContact(
            $category,
            '太郎',
            '山田',
            1,
            'older@example.com'
        );

        $newerContact = $this->createContact(
            $category,
            '花子',
            '佐藤',
            2,
            'newer@example.com'
        );

        $olderContact->created_at = '2026-08-14 10:00:00';
        $olderContact->save();

        $newerContact->created_at = '2026-08-15 10:00:00';
        $newerContact->save();

        $response = $this->actingAs($user)
            ->get('/contacts/export');

        $response->assertStatus(200);
        $response->assertDownload('contacts.csv');

        $content = $response->streamedContent();

        $newerPosition = strpos($content, 'newer@example.com');
        $olderPosition = strpos($content, 'older@example.com');

        $this->assertNotFalse($newerPosition);
        $this->assertNotFalse($olderPosition);
        $this->assertLessThan($olderPosition, $newerPosition);
    }
}
