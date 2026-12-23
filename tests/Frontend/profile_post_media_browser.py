"""Loopback Chromium regression: uv run --with playwright python tests/Frontend/profile_post_media_browser.py.

Requires project npm dependencies and Playwright Chromium (`uv run --with playwright playwright install chromium`).
No Laravel, credentials, test database, or production requests are needed.
"""

from collections import Counter
from functools import partial
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from subprocess import run
from tempfile import TemporaryDirectory
from threading import Event, Thread

from playwright.sync_api import expect, sync_playwright


ROOT = Path(__file__).resolve().parents[2]
BUILD = """
import { resolve } from 'node:path';
import react from '@vitejs/plugin-react';
import { build } from 'vite';
await build({
  configFile: false, envDir: false, publicDir: false, plugins: [react()], logLevel: 'warn',
  define: { 'process.env.NODE_ENV': JSON.stringify('production') },
  resolve: { alias: {
    '@': resolve('resources/js/spa'),
    '@D': resolve('resources/js/spa/apps/desktop'),
    '@glass': resolve('resources/js/vendor/liquid-glass'),
  } },
  build: { outDir: process.argv[1], emptyOutDir: false, lib: {
    entry: 'tests/Frontend/fixtures/profile-post-media.tsx', formats: ['es'],
    fileName: () => 'fixture.js', cssFileName: 'fixture',
  } },
});
"""
HTML = """<!doctype html><html data-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">
<link rel="stylesheet" href="/fixture.css"><style>
:root { --ds-bg-2: #edf0f2; --ds-surface: #fff; --ds-border: #d3d6da; --ds-text-primary: #222; --ds-text-secondary: #555; }
*, *::before, *::after { box-sizing: border-box; } button { border: 0; font: inherit; }
</style></head><body><div id="root"></div><script type="module" src="/fixture.js"></script></body></html>"""
IMAGE = b'<svg xmlns="http://www.w3.org/2000/svg" width="900" height="600"><path fill="green" d="M0 0h900v600H0z"/></svg>'
PORTRAIT = b'<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1500"><path fill="green" d="M0 0h900v1500H0z"/></svg>'
BUTTON = '.react-profile-post__image-button'


class FixtureServer(ThreadingHTTPServer):
    def __init__(self, directory):
        super().__init__(('127.0.0.1', 0), partial(FixtureHandler, directory=directory))
        self.requests = Counter()
        self.slow_started = Event()
        self.release_slow = Event()


class FixtureHandler(SimpleHTTPRequestHandler):
    def log_message(self, *_args):
        pass

    def do_GET(self):
        if not self.path.startswith('/media/'):
            return super().do_GET()

        self.server.requests[self.path] += 1
        if self.path == '/media/slow.svg':
            self.server.slow_started.set()
            if not self.server.release_slow.wait(10):
                return self.send_error(503)
        if self.path == '/media/broken.svg' or (self.path == '/media/recover.svg' and self.server.requests[self.path] == 1):
            self.send_response(404)
            self.send_header('Cache-Control', 'no-store')
            self.end_headers()
            return

        image = PORTRAIT if self.path == '/media/portrait.svg' else IMAGE
        self.send_response(200)
        self.send_header('Content-Type', 'image/svg+xml')
        self.send_header('Content-Length', str(len(image)))
        self.send_header('Cache-Control', 'public, max-age=3600')
        self.end_headers()
        self.wfile.write(image)


def render(page, sources, **options):
    page.evaluate('fixture => window.renderMediaFixture(fixture)', dict(sources=sources, **options))


def expect_clear(button):
    expect(button).not_to_have_attribute('aria-busy', 'true')
    image = button.locator('img')
    expect(image).to_have_count(1)  # a loaded original must never have a blurry sibling layered over it
    expect(image).to_have_js_property('naturalWidth', 900)
    expect(image).to_have_css('filter', 'none')
    expect(image).to_have_css('opacity', '1')
    return image


def exercise_media(page, server):
    button = page.locator(BUTTON)
    render(page, ['/media/slow.svg'], withThumbnail=True)
    expect(button).to_have_attribute('aria-busy', 'true')
    assert server.slow_started.wait(5), 'The on-screen lazy image did not request its source'
    loading_box = button.bounding_box()
    assert loading_box['height'] > 100
    expect(button.locator('img')).to_have_attribute('loading', 'lazy')
    expect(button.locator('img')).to_have_css('opacity', '0')
    server.release_slow.set()
    image = expect_clear(button)
    expect(image).to_have_css('transition-property', 'opacity')
    expect(image).to_have_css('transition-duration', '0.16s')
    assert button.bounding_box() == loading_box, 'Loading must not resize an unknown-ratio image'
    assert server.requests == {'/media/slow.svg': 1}, 'Do not fetch a separate thumbnail when the original is available'

    page.evaluate('window.renderMediaFixture(null)')
    expect(button).to_have_count(0)
    render(page, ['/media/slow.svg'])
    expect_clear(button)
    assert server.requests['/media/slow.svg'] == 1, 'Remount must reuse the browser cache'

    render(page, ['/media/broken.svg'], withThumbnail=True)
    expect(button).to_be_disabled()
    expect(button).to_have_accessible_name('Media unavailable')
    expect(button).to_have_text('Media unavailable')
    expect(button).not_to_have_attribute('aria-busy', 'true')
    expect(button.locator('img')).to_have_count(0)
    assert button.bounding_box() == loading_box
    assert not server.requests['/media/thumb.svg'], 'Failure must not trigger a hidden second fetch'

    page.emulate_media(reduced_motion='reduce')
    render(page, [None], withThumbnail=True)  # same media id; changing the source must reset the error
    thumbnail = expect_clear(button)
    expect(thumbnail).to_have_attribute('src', '/media/thumb.svg')
    assert thumbnail.evaluate('img => parseFloat(getComputedStyle(img).transitionDuration)') <= .001
    render(page, [None])  # legacy payload with LQIP, but no displayable source
    expect(button).to_have_text('Media unavailable')
    expect(button.locator('img')).to_have_count(0)

    with page.expect_response(lambda response: response.url.endswith('/media/recover.svg') and response.status == 404):
        render(page, ['/media/recover.svg'])
    expect(button).to_be_disabled()
    render(page, [None])
    render(page, ['/media/recover.svg'])  # a returning URL must not inherit the earlier failure
    expect_clear(button)
    assert server.requests['/media/recover.svg'] == 2

    # Older uploads may have no dimensions; fit the whole portrait without
    # changing the reserved timeline height once the image is decoded.
    render(page, ['/media/portrait.svg'])
    portrait = expect_clear(button)
    expect(portrait).to_have_js_property('naturalHeight', 1500)
    expect(portrait).to_have_css('object-fit', 'contain')
    assert button.bounding_box() == loading_box

    for count in (3, 5):
        render(page, [f'/media/album-{index}.svg' for index in range(count)])
        expect(button).to_have_count(count)
        tiles = [tile.bounding_box() for tile in button.all()]
        assert all(tile['height'] >= 44 for tile in tiles)
        assert tiles[0]['height'] > tiles[1]['height'] * 2, 'The first tile should fill two rows'
        assert page.locator('.react-profile-post__gallery').bounding_box()['height'] <= 310

    page.set_viewport_size({'width': 1280, 'height': 500})
    render(page, [f'/media/album-{index}.svg' for index in range(10)])
    gallery = page.locator('.react-profile-post__gallery')
    gallery_box = gallery.bounding_box()
    expect(button).to_have_count(10)
    for cell in gallery.locator('.react-profile-post__image-cell').all():
        tile = cell.locator('button').bounding_box()
        assert tile == cell.bounding_box(), 'Each image hit area must fit its cell'
        assert tile['height'] >= 44 and tile['y'] + tile['height'] <= gallery_box['y'] + gallery_box['height']
    assert gallery_box['height'] <= 240
    page.set_viewport_size({'width': 1280, 'height': 900})

    render(page, ['/media/offscreen.svg'], layout='profile', offscreen=True, metadata={'width': 900, 'height': 600})
    expect(button).to_have_attribute('aria-busy', 'true')
    assert not server.requests['/media/offscreen.svg'], 'A far-off-screen lazy image fetched before scrolling'
    assert abs(button.evaluate('(node) => node.clientWidth / node.clientHeight') - 1.5) < .02
    button.scroll_into_view_if_needed()
    expect_clear(button)

    render(page, ['/media/ok.svg', '/media/broken.svg'], id=2, sensitive=True)
    gallery = page.locator('.react-profile-post__gallery')
    expect(gallery).to_have_js_property('inert', True)
    page.get_by_role('button', name='Reveal sensitive media', exact=False).click()
    expect(gallery).to_have_js_property('inert', False)
    expect_clear(button.first)
    expect(button.last).to_be_disabled()
    button.first.click()
    assert page.evaluate('window.lightboxImages') == ['/media/ok.svg']

    render(page, ['/media/age-locked.svg'], id=3, locked=True)
    expect(page.get_by_role('link', name='Verify age')).to_have_attribute('href', '/verify-age')
    expect(page.locator('.react-profile-post__age-gate img')).to_have_css('filter', 'blur(22px)')
    expect(button).to_have_count(0)
    assert not server.requests['/media/age-locked.svg']


def main():
    with TemporaryDirectory(prefix='coli-profile-post-media-') as directory:
        run(['node', '--input-type=module', '--eval', BUILD, directory], cwd=ROOT, check=True)
        Path(directory, 'index.html').write_text(HTML, encoding='utf-8')
        with FixtureServer(directory) as server, sync_playwright() as playwright:
            thread = Thread(target=server.serve_forever, daemon=True)
            thread.start()
            browser = playwright.chromium.launch(headless=True)
            try:
                page = browser.new_page(viewport={'width': 1280, 'height': 900})
                errors = []
                page.on('pageerror', lambda error: errors.append(str(error)))
                page.goto(f'http://127.0.0.1:{server.server_port}')
                page.wait_for_load_state('networkidle')
                assert not errors, f'Fixture startup errors: {errors}'
                page.wait_for_function("typeof window.renderMediaFixture === 'function'")
                exercise_media(page, server)
                assert not errors, f'Fixture errors: {errors}'
            finally:
                server.release_slow.set()
                browser.close()
                server.shutdown()
                thread.join()
    print('ProfilePostCard desktop media: slow, ready, cached, error, thumbnail, lazy, and compliance states passed.')


if __name__ == '__main__':
    main()
