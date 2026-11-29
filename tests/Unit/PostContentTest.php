<?php

use App\Support\PostContent;

function words(int $count, string $word = 'word'): string
{
    return trim(str_repeat($word.' ', $count));
}

test('reading time is about 230 words a minute, rounded up, with tags stripped', function () {
    expect(PostContent::readingMinutes(''))->toBe(1)
        ->and(PostContent::readingMinutes('<p>'.words(230).'</p>'))->toBe(1)
        ->and(PostContent::readingMinutes('<p>'.words(231).'</p>'))->toBe(2)
        ->and(PostContent::readingMinutes('<p class="lead-paragraph-with-long-attributes">'.words(1150).'</p>'))->toBe(5);
});

test('words either side of a closing tag are counted separately', function () {
    expect(PostContent::countWords('<p>one</p><p>two</p><ul><li>three</li><li>four</li></ul>'))->toBe(4)
        ->and(PostContent::countWords('<p>fish &amp; chips</p>'))->toBe(3);
});

test('posts with three or more h2/h3 headings get stable ids and a table of contents', function () {
    $html = '<h2>The problem</h2><p>a</p><h3>Trade-offs &amp; costs</h3><p>b</p><h2>The problem</h2><p>c</p>';

    $content = PostContent::make($html);

    expect($content->hasTableOfContents())->toBeTrue()
        ->and($content->headings())->toBe([
            ['id' => 'the-problem', 'text' => 'The problem', 'level' => 2],
            ['id' => 'trade-offs-costs', 'text' => 'Trade-offs & costs', 'level' => 3],
            ['id' => 'the-problem-2', 'text' => 'The problem', 'level' => 2],
        ])
        ->and($content->html())->toContain('<h2 id="the-problem">The problem</h2>')
        ->and($content->html())->toContain('<h3 id="trade-offs-costs">')
        ->and($content->html())->toContain('<h2 id="the-problem-2">');

    // Same input, same ids.
    expect(PostContent::make($html)->html())->toBe($content->html());
});

test('existing heading ids are kept and never duplicated', function () {
    $content = PostContent::make('<h2 id="intro">Intro</h2><p id="setup">x</p><h2>Setup</h2><h2>End</h2>');

    expect(array_column($content->headings(), 'id'))->toBe(['intro', 'setup-2', 'end']);
});

test('headings with no letters fall back to a generic id', function () {
    $content = PostContent::make('<h2>???</h2><h2>!!!</h2><h2>Real</h2>');

    expect(array_column($content->headings(), 'id'))->toBe(['section', 'section-2', 'real']);
});

test('posts with fewer than three headings have no table of contents and are left untouched', function () {
    $html = '<h2>One</h2><p>Some <em>text</em></p><h3>Two</h3><h4>Not counted</h4>';

    $content = PostContent::make($html);

    expect($content->hasTableOfContents())->toBeFalse()
        ->and($content->headings())->toBe([])
        ->and($content->html())->toBe($html);
});

test('short posts get no call-to-action', function () {
    $content = PostContent::make('<p>'.words(600).'</p><p>'.words(600).'</p>');

    expect($content->hasCallToAction())->toBeFalse()
        ->and($content->parts())->toHaveCount(1);
});

test('long posts split about a third of the way in, between top-level blocks', function () {
    $html = '<p>'.words(300, 'alpha').'</p>'
        .'<pre><code>'.words(200, 'code').'</code></pre>'
        .'<ul><li>'.words(200, 'list').'</li></ul>'
        .'<p>'.words(300, 'beta').'</p>'
        .'<p>'.words(300, 'gamma').'</p>';

    $content = PostContent::make($html);

    expect($content->hasCallToAction())->toBeTrue();

    [$before, $after] = $content->parts();

    // 1,300 words: a third is about 433, reached at the end of the code block.
    expect($before)->toEndWith('</code></pre>')
        ->and($after)->toStartWith('<ul>')
        ->and($before.$after)->toBe($html);
});

test('the call-to-action never goes straight after a heading', function () {
    $html = '<p>'.words(400).'</p><h2>Next</h2><p>'.words(400).'</p><p>'.words(450).'</p>';

    [$before, $after] = PostContent::make($html)->parts();

    expect($before)->toEndWith('</h2><p>'.words(400).'</p>')
        ->and($after)->toBe('<p>'.words(450).'</p>');
});

test('a long post that is one block, or has nothing after the third, gets no call-to-action', function () {
    expect(PostContent::make('<div><p>'.words(1300).'</p></div>')->hasCallToAction())->toBeFalse()
        ->and(PostContent::make('<p>'.words(100).'</p><pre><code>'.words(1300).'</code></pre>')->hasCallToAction())->toBeFalse();
});

test('a long post with a table of contents keeps its ids across both parts', function () {
    $html = '<h2>A</h2><p>'.words(500).'</p><h2>B</h2><p>'.words(500).'</p><h2>C</h2><p>'.words(500).'</p>';

    $content = PostContent::make($html);

    expect($content->hasCallToAction())->toBeTrue()
        ->and($content->parts()[0])->toContain('<h2 id="a">')
        ->and($content->parts()[1])->toContain('<h2 id="c">');
});
