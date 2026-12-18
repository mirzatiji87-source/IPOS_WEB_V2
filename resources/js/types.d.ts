/// <reference types="vite/client" />
import { type PageProps as InertiaPageProps } from '@inertiajs/core';

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  roles: string[];
  permissions: string[];
}

export interface PageProps extends InertiaPageProps {
  auth: { user: AuthUser | null };
  flash: { message?: { type: string; text: string } };
  company?: { name?: string | null };
  errors?: Record<string, string>;
}
