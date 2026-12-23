import 'dotenv/config';
import path from 'node:path';
import express from 'express';
import session from 'express-session';
import { createRouter } from './src/routes.js';
import { buildViewLocals, renderLayout } from './src/render.js';
import type { Request, Response, NextFunction } from 'express';
import { t, type LangCode } from './src/lang.js';
import { basePath, envGet } from './src/helpers.js';

const app = express();
const PORT = Number(process.env.PORT ?? 3000);
const HOST = '0.0.0.0';
const BASE_PATH = basePath();

app.disable('x-powered-by');
app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(process.cwd(), 'views'));

app.use(express.urlencoded({ extended: true }));
app.use(express.json());

const sessionMiddleware = session({
  name: 'posedu.sid',
  secret: envGet('SESSION_SECRET', 'pos-edu-training-secret-key'),
  resave: false,
  saveUninitialized: true,
  cookie: {
    httpOnly: true,
    path: '/',
    maxAge: 1000 * 60 * 60 * 12,
  },
});

app.use((req, res, next) => {
  sessionMiddleware(req, res, () => {
    const isHttps = req.secure || req.headers['x-forwarded-proto'] === 'https';
    if (req.session) {
      req.session.cookie.secure = isHttps;
      req.session.cookie.sameSite = isHttps ? 'none' : 'lax';
    }
    next();
  });
});

// Prefix app redirects with APP_BASE_PATH when the app is mounted in a sub-folder
app.use((req, res, next) => {
  if (!BASE_PATH) {
    next();
    return;
  }
  const originalRedirect = res.redirect.bind(res) as unknown as (url: string, ...args: unknown[]) => void;
  (res as unknown as { redirect: (target: string, ...args: unknown[]) => void }).redirect = (target, ...args) => {
    let url = target;
    if (
      typeof url === 'string' &&
      url.startsWith('/') &&
      !url.startsWith('//') &&
      !(url === BASE_PATH || url.startsWith(BASE_PATH + '/') || url.startsWith(BASE_PATH + '?') || url.startsWith(BASE_PATH + '#'))
    ) {
      url = BASE_PATH + url;
    }
    originalRedirect(url, ...args);
  };
  next();
});

// Serve static assets from /public/assets at /assets (matching original PHP URLs)
app.use(
  `${BASE_PATH}/assets`,
  express.static(path.join(process.cwd(), 'public', 'assets'), {
    setHeaders(res, filePath) {
      if (filePath.endsWith('.css') || filePath.endsWith('.js')) {
        res.setHeader('Cache-Control', 'no-store, must-revalidate');
      }
    },
  })
);

if (BASE_PATH) {
  app.get('/', (req, res) => {
    res.redirect(`${BASE_PATH}/login`);
  });
}

// Application routes
app.use(BASE_PATH || '/', createRouter());

// 404 handler
app.use((req, res) => {
  const locals = buildViewLocals(req);
  const lang = locals.lang as LangCode;
  res.status(404);
  renderLayout(req, res, 'errors/404', { title: t(lang, 'errors.404') });
});

// Error handler (avoid leaking stack traces to clients)
app.use((err: unknown, req: Request, res: Response, _next: NextFunction) => {
  console.error('[POS EDU] Unhandled error:', err);
  if (res.headersSent) return;
  const status =
    typeof err === 'object' && err !== null && 'status' in err && typeof (err as { status?: unknown }).status === 'number'
      ? Math.max(400, Math.min(599, (err as { status: number }).status))
      : 500;
  const statusMsg = err instanceof Error ? err.message : 'Internal Server Error';
  res.status(status);
  renderLayout(req, res, 'errors/500', {
    title: status === 400 ? 'Yêu cầu không hợp lệ' : 'Lỗi hệ thống',
    errorMessage: process.env.NODE_ENV === 'production' ? '' : statusMsg,
  });
});

app.listen(PORT, HOST, () => {
  console.log(`POS EDU server listening on http://${HOST}:${PORT}`);
});
