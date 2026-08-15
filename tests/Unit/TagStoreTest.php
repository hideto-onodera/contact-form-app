<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TagStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_name_is_required(): void
    {
        $request = new StoreTagRequest;

        $validator = Validator::make([
            'name' => '',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_tag_name_must_not_exceed_50_characters(): void
    {
        $request = new StoreTagRequest;

        $validator = Validator::make([
            'name' => str_repeat('あ', 51),
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }

    public function test_tag_name_must_be_unique(): void
    {
        Tag::create([
            'name' => '質問',
        ]);

        $request = new StoreTagRequest;

        $validator = Validator::make([
            'name' => '質問',
        ], $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }
}
