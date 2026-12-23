import crypto from 'node:crypto';
import bcrypt from 'bcryptjs';
import type { NextFunction, Request, Response } from 'express';
import { store } from './store.js';
import type { FlashMessage, User, UserRole } from './types.js';
import type { LangCode } from './lang.js';
import { renderErrorPage } from './render.js';

declare module 'express-session' {
  interface SessionData {
    uid?: number;
    lang?: LangCode;
    csrf?: string;
    flash?: FlashMessage[];
    old?: Record<string, string>;
    kitchen?: Record<number, { at: string; items: unknown[] }>;
  }
}

const PERMISSION_MAP: Record<'manager' | 'cashier', string[]> = {
  manager: [
    'approve_void',
    'inventory.manage',
    'reports.all',
    'reports.shift',
    'menu.manage',
    'order.create',
    'order.payment',
    'order.discount',
    'table.move',
    'customer.manage',
    'doc.bndh',
    'doc.return',
    'shift.open',
    'shift.close',
  ],
  cashier: [
    'order.create',
    'order.payment',
    'order.discount',
    'table.move',
    'customer.manage',
    'doc.bndh',
    'shift.open',
    'shift.close',
    'reports.shift',
  ],
};

export function findUserByUsername(username: string): User | undefined {
  return store.users.find((u) => u.username === username);
}

export function findUserById(userId: number): User | undefined {
  return store.users.find((u) => u.user_id === userId);
}

export function attemptLogin(
  req: Request,
  username: string,
  password: string
): { ok: true; user: User } | { ok: false; error: string } {
  const user = findUserByUsername(username);
  if (!user || user.is_active !== 1) {
    return { ok: false, error: 'auth.invalid' };
  }
  if (!bcrypt.compareSync(password, user.password_hash)) {
    return { ok: false, error: 'auth.invalid' };
  }
  const now = new Date();
  const pad = (x: number) => String(x).padStart(2, '0');
  user.last_login_at = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
  return { ok: true, user };
}

export function currentUser(req: Request): User | null {
  const uid = req.session?.uid;
  if (!uid) return null;
  const user = findUserById(uid);
  if (!user || user.is_active !== 1) {
    delete req.session.uid;
    return null;
  }
  return user;
}

export function hasPermission(user: User | null, perm: string): boolean {
  if (!user) return false;
  if (user.role === 'admin') return true;
  return PERMISSION_MAP[user.role]?.includes(perm) ?? false;
}

export function createUser(
  username: string,
  fullName: string,
  password: string,
  role: UserRole,
  terminalNo: number
): User {
  const now = new Date();
  const pad = (x: number) => String(x).padStart(2, '0');
  const createdAt = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
  const user: User = {
    user_id: store.seq.user++,
    username,
    password_hash: bcrypt.hashSync(password, 8),
    full_name: fullName,
    email: `${username}@agc.edu.vn`,
    role,
    pos_terminal_no: terminalNo,
    is_active: 1,
    last_login_at: null,
    created_at: createdAt,
  };
  store.users.push(user);
  return user;
}

export function getCsrfToken(req: Request): string {
  if (!req.session.csrf) {
    req.session.csrf = crypto.randomBytes(24).toString('hex');
  }
  return req.session.csrf;
}

export function verifyCsrf(req: Request, res: Response): boolean {
  const token = String(req.body?._token ?? req.headers['x-csrf-token'] ?? '');
  const expected = getCsrfToken(req);
  const tokenBuf = Buffer.from(token);
  const expectedBuf = Buffer.from(expected);
  if (!token || tokenBuf.length !== expectedBuf.length) {
    renderErrorPage(req, res, 419, 'errors/419', 'Phiên làm việc hết hạn');
    return false;
  }
  const ok = crypto.timingSafeEqual(tokenBuf, expectedBuf);
  if (!ok) {
    renderErrorPage(req, res, 419, 'errors/419', 'Phiên làm việc hết hạn');
    return false;
  }
  return true;
}

export function addFlash(req: Request, type: FlashMessage['type'], message: string): void {
  if (!req.session.flash) req.session.flash = [];
  req.session.flash.push({ type, message });
}

export function consumeFlashes(req: Request): FlashMessage[] {
  const list = req.session?.flash ?? [];
  if (req.session) req.session.flash = [];
  return list;
}

export function requireLogin(req: Request, res: Response, next: NextFunction): void {
  if (!currentUser(req)) {
    res.redirect('/login');
    return;
  }
  next();
}

export function requireRole(...roles: UserRole[]) {
  return (req: Request, res: Response, next: NextFunction): void => {
    const user = currentUser(req);
    if (!user) {
      res.redirect('/login');
      return;
    }
    if (user.role === 'admin' || roles.includes(user.role)) {
      next();
      return;
    }
    renderErrorPage(req, res, 403, 'errors/403', 'Không có quyền truy cập');
  };
}

export function requirePerm(perm: string) {
  return (req: Request, res: Response, next: NextFunction): void => {
    const user = currentUser(req);
    if (!user) {
      res.redirect('/login');
      return;
    }
    if (hasPermission(user, perm)) {
      next();
      return;
    }
    renderErrorPage(req, res, 403, 'errors/403', 'Không có quyền truy cập');
  };
}
