// A tiny reverse proxy that gzips text responses, standing in for Cloudflare in front of
// `php artisan serve` (which sends everything uncompressed), so Lighthouse in CI measures what
// visitors actually download. No dependencies.
//
//   UPSTREAM=http://127.0.0.1:8001 PORT=8000 node tests/perf/gzip-proxy.mjs

import http from 'node:http';
import zlib from 'node:zlib';

const upstream = new URL(process.env.UPSTREAM ?? 'http://127.0.0.1:8001');
const port = Number(process.env.PORT ?? 8000);
const compressible = /^(text\/|application\/(javascript|json|xml|rss\+xml|manifest\+json)|image\/svg\+xml)/;

http.createServer((request, response) => {
    const proxied = http.request({
        hostname: upstream.hostname,
        port: upstream.port,
        path: request.url,
        method: request.method,
        headers: { ...request.headers, host: request.headers.host, 'accept-encoding': 'identity' },
    }, (upstreamResponse) => {
        upstreamResponse.on('error', () => response.destroy());

        const headers = { ...upstreamResponse.headers };
        const gzip = /\bgzip\b/.test(request.headers['accept-encoding'] ?? '')
            && compressible.test(headers['content-type'] ?? '')
            && !headers['content-encoding'];

        if (!gzip) {
            response.writeHead(upstreamResponse.statusCode, headers);
            upstreamResponse.pipe(response);

            return;
        }

        delete headers['content-length'];
        headers['content-encoding'] = 'gzip';
        headers.vary = headers.vary ? `${headers.vary}, Accept-Encoding` : 'Accept-Encoding';
        response.writeHead(upstreamResponse.statusCode, headers);
        upstreamResponse.pipe(zlib.createGzip()).pipe(response);
    });

    // An upstream connection can drop after the response has started (the browser cancelling a
    // video download, say). Then the only thing left to do is close this response too: writing a
    // 502 header at that point would throw and take the whole proxy down mid-run.
    proxied.on('error', (error) => {
        if (response.headersSent) {
            response.destroy();

            return;
        }

        response.writeHead(502, { 'content-type': 'text/plain' });
        response.end(`Upstream error: ${error.message}`);
    });

    // And the other way round: a browser that gives up on a request shouldn't leave it running upstream.
    response.on('close', () => proxied.destroy());

    request.pipe(proxied);
}).listen(port, '127.0.0.1', () => console.log(`gzip proxy on http://127.0.0.1:${port} → ${upstream.origin}`));
