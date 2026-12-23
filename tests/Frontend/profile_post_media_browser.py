"""Loopback Chromium regression: uv run --with playwright python tests/Frontend/profile_post_media_browser.py.

Requires project npm dependencies and Playwright Chromium (`uv run --with playwright playwright install chromium`).
Set PLAYWRIGHT_CHROMIUM_EXECUTABLE to use an existing compatible Chromium.
No Laravel, credentials, test database, or production requests are needed.
"""

import os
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
LONG_PORTRAIT = b'<svg xmlns="http://www.w3.org/2000/svg" width="100" height="2400"><path fill="green" d="M0 0h100v2400H0z"/></svg>'
ULTRAWIDE = b'<svg xmlns="http://www.w3.org/2000/svg" width="2400" height="24"><path fill="green" d="M0 0h2400v24H0z"/></svg>'
BUTTON = '.react-profile-post__image-button'


class FixtureServer(ThreadingHTTPServer):
    def __init__(self, directory):
        super().__init__(('127.0.0.1', 0), partial(FixtureHandler, directory=directory))
        self.requests = Counter()
        self.slow_started = Event()
        self.release_slow = Event()
        self.slow_portrait_started = Event()
        self.release_slow_portrait = Event()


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
        if self.path == '/media/slow-portrait.svg':
            self.server.slow_portrait_started.set()
            if not self.server.release_slow_portrait.wait(10):
                return self.send_error(503)
        if self.path == '/media/broken.svg' or (self.path == '/media/recover.svg' and self.server.requests[self.path] == 1):
            self.send_response(404)
            self.send_header('Cache-Control', 'no-store')
            self.end_headers()
            return

        image = {
            '/media/portrait.svg': PORTRAIT,
            '/media/portrait-flag.svg': PORTRAIT,
            '/media/slow-portrait.svg': PORTRAIT,
            '/media/album-portrait.svg': PORTRAIT,
            '/media/long.svg': LONG_PORTRAIT,
            '/media/ultrawide.svg': ULTRAWIDE,
        }.get(self.path, IMAGE)
        self.send_response(200)
        self.send_header('Content-Type', 'image/svg+xml')
        self.send_header('Content-Length', str(len(image)))
        self.send_header('Cache-Control', 'public, max-age=3600')
        self.end_headers()
        self.wfile.write(image)


def render(page, sources, **options):
    page.evaluate('fixture => window.renderMediaFixture(fixture)', dict(sources=sources, **options))


def expect_clear(button, natural_width=900):
    expect(button).not_to_have_attribute('aria-busy', 'true')
    image = button.locator('img')
    expect(image).to_have_count(1)  # a loaded original must never have a blurry sibling layered over it
    expect(image).to_have_js_property('naturalWidth', natural_width)
    expect(image).to_have_css('filter', 'none')
    expect(image).to_have_css('opacity', '1')
    return image


def layout_box(locator):
    # React's DOM update can precede the frame exposed through Chromium's box model API.
    return locator.evaluate('''async node => {
      await new Promise(requestAnimationFrame);
      return node.getBoundingClientRect().toJSON();
    }''')


def start_post_menu_sampling(page):
    page.evaluate("""() => {
      const wrapper = document.querySelector('.react-profile-post__menu');
      const original = wrapper.querySelector('svg');
      window.postMenuFrames = (async () => {
        const finish = performance.now() + 600;
        while (performance.now() < finish) {
          const glyphs = wrapper.querySelectorAll('svg');
          if (glyphs.length !== 1 || glyphs[0] !== original) return false;
          await new Promise(requestAnimationFrame);
        }
        return true;
      })();
    }""")


def exercise_post_menu(page):
    trigger = page.locator('.react-profile-post__menu-trigger')
    expect(trigger).to_have_count(1)
    expect(trigger).to_have_attribute('aria-expanded', 'false')
    expect(trigger.locator('canvas')).to_have_count(0)
    start_post_menu_sampling(page)
    trigger.click()
    expect(trigger).to_have_attribute('aria-expanded', 'true')
    panel = page.locator('.react-profile-post__menu-content')
    expect(panel).to_be_visible()
    expect(panel).to_have_attribute('data-glass-popup', '')
    expect(panel.locator('[data-glass-list]')).to_have_count(1)
    expect(trigger.locator('canvas')).to_have_count(1)
    assert page.evaluate('window.postMenuFrames'), 'The opening transition must keep the original ellipsis alone'
    start_post_menu_sampling(page)
    trigger.click()
    expect(trigger).to_have_attribute('aria-expanded', 'false')
    expect(panel).to_be_hidden(timeout=20000)  # Software WebGL can be slow; do not assert animation duration.
    assert page.evaluate('window.postMenuFrames'), 'The closing transition must keep the original ellipsis alone'

    trigger.focus()
    page.keyboard.press('ArrowDown')
    expect(page.locator('.react-profile-post__menu-content')).to_be_visible()
    page.keyboard.press('Escape')
    expect(trigger).to_be_focused()
    expect(trigger).to_have_attribute('aria-expanded', 'false')


def exercise_media(page, server):
    button = page.locator(BUTTON)
    gallery = page.locator('.react-profile-post__gallery')
    render(page, ['/media/slow.svg'], withThumbnail=True)
    expect(button).to_have_attribute('aria-busy', 'true')
    assert server.slow_started.wait(5), 'The on-screen lazy image did not request its source'
    loading_box = layout_box(button)
    assert loading_box['height'] > 100
    expect(button.locator('img')).to_have_attribute('loading', 'lazy')
    expect(button.locator('img')).to_have_css('opacity', '0')
    server.release_slow.set()
    image = expect_clear(button)
    expect(image).to_have_css('transition-property', 'opacity')
    expect(image).to_have_css('transition-duration', '0.16s')
    loaded_box = layout_box(button)
    assert abs(loaded_box['height'] - loading_box['height']) < 1, 'Media decode must not shift the feed vertically'
    assert abs(loaded_box['width'] / loaded_box['height'] - 1.5) < .02, 'Single image should use its natural ratio'
    expect(page.locator('.react-profile-post__views svg')).to_have_count(1)
    expect(page.locator('.react-profile-post__views svg')).to_have_attribute('viewBox', '0 0 256 256')
    assert server.requests == {'/media/slow.svg': 1}, 'Do not fetch a separate thumbnail when the original is available'
    exercise_post_menu(page)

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
    assert layout_box(button) == loading_box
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
    portrait_box = layout_box(button)
    assert abs(portrait_box['height'] - loading_box['height']) < 1, 'Portrait measurements should not change timeline height'
    assert abs(portrait_box['width'] / portrait_box['height'] - .6) < .02, 'Long image should no longer sit in a wide landscape frame'
    assert portrait_box['width'] < loaded_box['width'] * .5

    render(page, ['/media/portrait-flag.svg'], metadata={'is_portrait': True})
    flagged_portrait = expect_clear(button)
    expect(flagged_portrait).to_have_js_property('naturalHeight', 1500)
    flagged_box = layout_box(button)
    assert abs(flagged_box['height'] - loading_box['height']) < 1
    assert abs(flagged_box['width'] / flagged_box['height'] - .6) < .02, 'Measured dimensions must replace the approximate portrait flag'

    page.set_viewport_size({'width': 390, 'height': 844})
    render(page, ['/media/slow-portrait.svg'])
    expect(button).to_have_attribute('aria-busy', 'true')
    assert server.slow_portrait_started.wait(5), 'The phone portrait source did not start loading'
    expect(gallery).to_have_css('aspect-ratio', '1.6 / 1')
    phone_loading_box = layout_box(button)
    server.release_slow_portrait.set()
    expect_clear(button)
    expect(gallery).to_have_css('aspect-ratio', '0.6 / 1')
    phone_box = layout_box(button)
    assert abs(phone_box['width'] / phone_box['height'] - .6) < .02
    assert phone_box['width'] < phone_loading_box['width'] * .5
    page.set_viewport_size({'width': 1280, 'height': 900})
    resized_box = layout_box(button)
    assert abs(resized_box['width'] / resized_box['height'] - .6) < .02
    assert resized_box['width'] > phone_box['width'] * 1.3, f'Measured image ratios must remain responsive after viewport resize: {phone_box} -> {resized_box}'

    render(page, ['/media/album-portrait.svg', '/media/ok.svg'], id=97)
    expect(button).to_have_count(2)
    for tile in button.all():
        expect_clear(tile)
    render(page, ['/media/album-portrait.svg'], id=97)  # This source has only been measured as an album tile.
    expect_clear(button)
    expect(gallery).to_have_css('aspect-ratio', '0.6 / 1')
    album_single_box = layout_box(button)
    assert abs(album_single_box['width'] / album_single_box['height'] - .6) < .02, 'A loaded album image must retain its measured ratio when shown alone'

    for count in (3, 5):
        render(page, [f'/media/album-{index}.svg' for index in range(count)])
        expect(button).to_have_count(count)
        tiles = [layout_box(tile) for tile in button.all()]
        assert all(tile['height'] >= 44 for tile in tiles)
        assert tiles[0]['height'] > tiles[1]['height'] * 2, 'The first tile should fill two rows'
        assert layout_box(gallery)['height'] <= 310

    page.set_viewport_size({'width': 1280, 'height': 500})
    render(page, [f'/media/album-{index}.svg' for index in range(10)])
    expect(button).to_have_count(10)
    gallery_box = layout_box(gallery)
    for cell in gallery.locator('.react-profile-post__image-cell').all():
        tile = layout_box(cell.locator('button'))
        assert tile == layout_box(cell), 'Each image hit area must fit its cell'
        assert tile['height'] >= 44 and tile['y'] + tile['height'] <= gallery_box['y'] + gallery_box['height']
    assert gallery_box['height'] <= 240
    render(page, ['/media/long.svg'], sensitive=True)
    long_image = button.locator('img')
    expect(button).not_to_have_attribute('aria-busy', 'true')
    expect(long_image).to_have_js_property('naturalWidth', 100)
    expect(long_image).to_have_js_property('naturalHeight', 2400)
    expect(long_image).to_have_css('object-fit', 'contain')
    cover = page.locator('.react-profile-post__sensitive-cover')
    gallery_box = layout_box(gallery)
    cover_box = layout_box(cover)
    assert gallery_box['width'] >= 46 and gallery_box['height'] >= 46
    assert abs(gallery_box['x'] - cover_box['x']) < 1 and abs(gallery_box['width'] - cover_box['width']) < 1
    assert abs(gallery_box['y'] - cover_box['y']) < 1 and abs(gallery_box['height'] - cover_box['height']) < 1
    assert cover.evaluate('node => node.scrollWidth <= node.clientWidth + 1')

    render(page, ['/media/ultrawide.svg'], sensitive=True)
    expect(button.locator('img')).to_have_js_property('naturalHeight', 24)
    cover_box = layout_box(cover)
    assert cover_box['height'] >= 72
    page.evaluate("document.documentElement.style.fontSize = '32px'")
    assert cover.evaluate('node => node.firstElementChild.getBoundingClientRect().top >= node.getBoundingClientRect().top')
    page.evaluate("document.documentElement.style.fontSize = '16px'")

    render(page, ['/media/ultrawide.svg'])
    ultra_image = expect_clear(button, natural_width=2400)
    expect(ultra_image).to_have_js_property('naturalWidth', 2400)
    expect(ultra_image).to_have_js_property('naturalHeight', 24)
    ultra_box = layout_box(button)
    assert layout_box(gallery)['height'] >= 46 and ultra_box['height'] >= 44, 'A very wide image still needs a usable media hit area'

    render(page, ['/media/broken.svg'], metadata={'width': 100, 'height': 2400})
    expect(button).to_be_disabled()
    fallback = button.locator('.react-profile-post__media-fallback')
    assert fallback.evaluate('node => node.scrollWidth <= node.clientWidth + 1'), 'Unavailable-media text must fit its frame'

    render(page, ['/media/ok.svg', '/media/broken.svg'], metadata={'width': 100, 'height': 2400})
    expect(button).to_have_count(2)
    expect(button.last).to_be_disabled()
    assert layout_box(gallery)['width'] > 500, 'A failed tile must not narrow a multi-image gallery'

    render(page, [f'/media/album-{index}.svg' for index in range(10)], sensitive=True)
    expect(button).to_have_count(10)
    expect(gallery).to_have_js_property('inert', True)
    expect(gallery).to_have_css('min-height', '238px')
    covered_height = gallery.evaluate('node => node.offsetHeight')
    page.get_by_role('button', name='Reveal sensitive media', exact=False).click()
    expect(gallery).to_have_js_property('inert', False)
    expect(gallery).to_have_js_property('offsetHeight', covered_height)
    page.set_viewport_size({'width': 1280, 'height': 900})

    render(page, ['/media/offscreen.svg'], layout='profile', offscreen=True, metadata={'width': 900, 'height': 600})
    expect(button).to_have_attribute('aria-busy', 'true')
    assert not server.requests['/media/offscreen.svg'], 'A far-off-screen lazy image fetched before scrolling'
    assert abs(button.evaluate('(node) => node.clientWidth / node.clientHeight') - 1.5) < .02
    button.scroll_into_view_if_needed()
    expect_clear(button)

    render(page, ['/media/ok.svg', '/media/broken.svg'], id=2, sensitive=True)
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
            browser = playwright.chromium.launch(
                headless=True,
                executable_path=os.environ.get('PLAYWRIGHT_CHROMIUM_EXECUTABLE') or None,
            )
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
                server.release_slow_portrait.set()
                browser.close()
                server.shutdown()
                thread.join()
    print('Desktop post cards: responsive media, loading and fallback states, views icon, and menu regressions passed.')


if __name__ == '__main__':
    main()
