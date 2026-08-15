<?php

namespace Tests\Unit;

use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TagUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_can_be_updated(): void
    {
        $tag = Tag::create([
            'name' => '変更前',
        ]);

        $tag->update([
            'name' => '変更後',
        ]);

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => '変更後',
        ]);
    }

    public function test_current_tag_name_is_accepted(): void
    {
        $tag = Tag::create([
            'name' => '質問',
        ]);

        $request = UpdateTagRequest::create(
            '/admin/tags/'.$tag->id,
            'PUT',
            ['name' => '質問']
        );

        $request->setRouteResolver(function () use ($tag) {
            return new class($tag)
            {
                public function __construct(private Tag $tag) {}

                public function parameter($key, $default = null)
                {
                    return $key === 'tag' ? $this->tag : $default;
                }
            };
        });

        $validator = Validator::make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_duplicate_tag_name_is_rejected(): void
    {
        Tag::create([
            'name' => '質問',
        ]);

        $tag = Tag::create([
            'name' => '要望',
        ]);

        $request = UpdateTagRequest::create(
            '/admin/tags/'.$tag->id,
            'PUT',
            ['name' => '質問']
        );

        $request->setRouteResolver(function () use ($tag) {
            return new class($tag)
            {
                public function __construct(private Tag $tag) {}

                public function parameter($key, $default = null)
                {
                    return $key === 'tag' ? $this->tag : $default;
                }
            };
        });

        $validator = Validator::make(
            $request->all(),
            $request->rules()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('name', $validator->errors()->toArray());
    }
}
