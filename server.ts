import 'dotenv/config';
import path from 'node:path';
import express from 'express';
import session from 'express-session';
import { buildViewLocals, createRouter, renderLayout } from './src/routes.js';
import { t, type LangCode } from './src/lang.js';
import { envGet } from './src/helpers.js';

const app = express();
const PORT = Number(process.env.PORT ?? 3000);
const HOST = '0.0.0.0';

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

// Serve static assets from /public/assets at /assets (matching original PHP URLs)
app.use(
  '/assets',
  express.static(path.join(process.cwd(), 'public', 'assets'), {
    setHeaders(res, filePath) {
      if (filePath.endsWith('.css') || filePath.endsWith('.js')) {
        res.setHeader('Cache-Control', 'no-store, must-revalidate');
      }
    },
  })
);

// Application routes
app.use('/', createRouter());

// 404 handler
app.use((req, res) => {
  const locals = buildViewLocals(req);
  const lang = locals.lang as LangCode;
  res.status(404);
  renderLayout(req, res, 'errors/404', { title: t(lang, 'errors.404') });
});

app.listen(PORT, HOST, () => {
  console.log(`POS EDU server listening on http://${HOST}:${PORT}`);
});
