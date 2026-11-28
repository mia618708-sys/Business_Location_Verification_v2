export interface User {
  id: number;
  name: string;
  email: string;
  role: 'admin' | 'supervisor' | 'operator' | 'field_officer';
  is_active: boolean;
  last_login_at?: string;
  created_at: string;
}

export interface ApiResponse<T> {
  success: boolean;
  data: T;
  meta?: Record<string, any>;
  errors?: Array<{
    code: string;
    detail: string;
    field?: string;
  }>;
}

export interface PaginatedMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from?: number;
  to?: number;
}
