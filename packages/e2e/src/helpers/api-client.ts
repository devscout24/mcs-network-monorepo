import type { APIRequestContext, APIResponse } from "@playwright/test";
import { expect } from "@playwright/test";
import { existsSync, readFileSync } from "node:fs";
import { E2E_URLS, SEEDED_ACCOUNTS } from "../fixtures/test-data";
import { TOKENS_FILE, type CachedTokens } from "../fixtures/global-setup";

export interface JsonEnvelope<T = unknown> {
  success?: boolean;
  message?: string;
  data?: T;
  errors?: Record<string, string[]>;
  [key: string]: unknown;
}

export class McsApiClient {
  private adminToken: string | null = null;
  private engineerTokens = new Map<string, string>();

  constructor(private readonly request: APIRequestContext) {
    if (existsSync(TOKENS_FILE)) {
      try {
        const cached = JSON.parse(readFileSync(TOKENS_FILE, "utf-8")) as CachedTokens;
        if (cached.admin) this.adminToken = cached.admin;
        if (cached.engineers) {
          for (const [email, token] of Object.entries(cached.engineers)) {
            this.engineerTokens.set(email, token);
          }
        }
      } catch {
        // Ignore malformed cache; fallback to live login
      }
    }
  }

  private url(path: string): string {
    const clean = path.startsWith("/") ? path : `/${path}`;
    return `${E2E_URLS.api}${clean}`;
  }

  async get(path: string, token?: string): Promise<APIResponse> {
    return this.request.get(this.url(path), {
      headers: {
        Accept: "application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  }

  async post(path: string, data?: unknown, token?: string): Promise<APIResponse> {
    return this.request.post(this.url(path), {
      data,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  }

  async put(path: string, data?: unknown, token?: string): Promise<APIResponse> {
    return this.request.put(this.url(path), {
      data,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  }

  async patch(path: string, data?: unknown, token?: string): Promise<APIResponse> {
    return this.request.patch(this.url(path), {
      data,
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  }

  async delete(path: string, token?: string): Promise<APIResponse> {
    return this.request.delete(this.url(path), {
      headers: {
        Accept: "application/json",
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  }

  async getAdminToken(): Promise<string> {
    if (this.adminToken) return this.adminToken;

    const res = await this.post("/auth/admin/login", {
      email: SEEDED_ACCOUNTS.admin.email,
      password: SEEDED_ACCOUNTS.admin.password,
    });
    expect(res.status(), `Admin API login failed: ${await res.text()}`).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ token?: string }>;
    const token = body.data?.token || (body.token as string | undefined);
    expect(token, "Admin login did not return a Bearer token").toBeTruthy();
    this.adminToken = token!;
    return this.adminToken;
  }

  async getEngineerToken(
    email: string = SEEDED_ACCOUNTS.engineerTom.email,
    password: string = SEEDED_ACCOUNTS.engineerTom.password
  ): Promise<string> {
    const cached = this.engineerTokens.get(email);
    if (cached) return cached;

    const res = await this.post("/auth/engineer/login", { email, password });
    expect(res.status(), `Engineer API login failed for ${email}: ${await res.text()}`).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ token?: string }>;
    const token = body.data?.token || (body.token as string | undefined);
    expect(token, "Engineer login did not return a Bearer token").toBeTruthy();
    this.engineerTokens.set(email, token!);
    return token!;
  }

  async listServices(): Promise<Array<{ id: number; slug: string; name: string; price_from?: number | string }>> {
    const res = await this.get("/services");
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<Array<{ id: number; slug: string; name: string; price_from?: number | string }>>;
    return body.data || [];
  }

  async listEngineerJobs(
    email: string = SEEDED_ACCOUNTS.engineerTom.email
  ): Promise<Array<{ id: number; status: string; booking_reference?: string; booking?: { reference: string; customer_name: string } }>> {
    const token = await this.getEngineerToken(email);
    const res = await this.get("/engineer/jobs?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{
      data?: Array<{ id: number; status: string; booking_reference?: string; booking?: { reference: string; customer_name: string } }>;
    } | Array<{ id: number; status: string; booking_reference?: string; booking?: { reference: string; customer_name: string } }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }

  async listAdminContacts(): Promise<Array<{ id: number; email: string; name: string; status?: string; is_resolved?: boolean }>> {
    const token = await this.getAdminToken();
    const res = await this.get("/admin/contacts?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ data?: Array<{ id: number; email: string; name: string; status?: string; is_resolved?: boolean }> } | Array<{ id: number; email: string; name: string; status?: string; is_resolved?: boolean }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }

  async deleteAdminContact(id: number): Promise<void> {
    const token = await this.getAdminToken();
    await this.delete(`/admin/contacts/${id}`, token);
  }

  async listAdminArticles(): Promise<Array<{ id: number; slug: string; title: string; is_published?: boolean }>> {
    const token = await this.getAdminToken();
    const res = await this.get("/admin/articles?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ data?: Array<{ id: number; slug: string; title: string; is_published?: boolean }> } | Array<{ id: number; slug: string; title: string; is_published?: boolean }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }

  async deleteAdminArticle(id: number): Promise<void> {
    const token = await this.getAdminToken();
    await this.delete(`/admin/articles/${id}`, token);
  }

  async listAdminApplications(): Promise<Array<{ id: number; email: string; name: string; status: string }>> {
    const token = await this.getAdminToken();
    const res = await this.get("/admin/applications?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ data?: Array<{ id: number; email: string; name: string; status: string }> } | Array<{ id: number; email: string; name: string; status: string }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }

  async listAdminBookings(): Promise<Array<{ id: number; reference: string; customer_email: string; status: string }>> {
    const token = await this.getAdminToken();
    const res = await this.get("/admin/bookings?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ data?: Array<{ id: number; reference: string; customer_email: string; status: string }> } | Array<{ id: number; reference: string; customer_email: string; status: string }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }

  async listAdminReviews(): Promise<Array<{ id: number; comment?: string; is_published: boolean; token?: string }>> {
    const token = await this.getAdminToken();
    const res = await this.get("/admin/reviews?per_page=50", token);
    expect(res.status()).toBe(200);
    const body = (await res.json()) as JsonEnvelope<{ data?: Array<{ id: number; comment?: string; is_published: boolean; token?: string }> } | Array<{ id: number; comment?: string; is_published: boolean; token?: string }>>;
    if (Array.isArray(body.data)) return body.data;
    return body.data?.data || [];
  }
}
