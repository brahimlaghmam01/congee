import { useAuth } from '@/lib/auth-context';
import { useCallback } from 'react';

interface ApiOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'DELETE' | 'PATCH';
  body?: any;
  headers?: Record<string, string>;
}

interface ApiResponse<T = any> {
  success: boolean;
  message: string;
  data?: T;
  errors?: Record<string, string>;
}

export function useApi() {
  const { token } = useAuth();
  const apiUrl = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8000';

  const request = useCallback(
    async <T = any,>(endpoint: string, options: ApiOptions = {}): Promise<ApiResponse<T>> => {
      const url = `${apiUrl}${endpoint.startsWith('/') ? endpoint : '/' + endpoint}`;
      const headers: Record<string, string> = {
        'Content-Type': 'application/json',
        ...options.headers,
      };

      if (token) {
        headers['Authorization'] = `Bearer ${token}`;
      }

      try {
        const response = await fetch(url, {
          method: options.method || 'GET',
          headers,
          body: options.body ? JSON.stringify(options.body) : undefined,
        });

        const data: ApiResponse<T> = await response.json();

        if (!response.ok) {
          throw new Error(data.message || `API error: ${response.status}`);
        }

        return data;
      } catch (error) {
        console.error(`API request failed for ${endpoint}:`, error);
        throw error;
      }
    },
    [token, apiUrl]
  );

  const get = useCallback(
    <T = any,>(endpoint: string) => request<T>(endpoint, { method: 'GET' }),
    [request]
  );

  const post = useCallback(
    <T = any,>(endpoint: string, body: any) => request<T>(endpoint, { method: 'POST', body }),
    [request]
  );

  const put = useCallback(
    <T = any,>(endpoint: string, body: any) => request<T>(endpoint, { method: 'PUT', body }),
    [request]
  );

  const delete_ = useCallback(
    <T = any,>(endpoint: string) => request<T>(endpoint, { method: 'DELETE' }),
    [request]
  );

  return { request, get, post, put, delete: delete_ };
}
