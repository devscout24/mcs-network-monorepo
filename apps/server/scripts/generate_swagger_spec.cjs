const fs = require('fs');
const path = require('path');

const spec = {
  openapi: "3.0.3",
  info: {
    title: "MCS Network REST API",
    version: "1.0.0",
    description: "Comprehensive, production-grade RESTful API documentation for MCS Network — UK Mobile Caravan & Motorhome Servicing Marketplace. All endpoints follow a consistent JSON response envelope: `{ success: boolean, message: string, data?: any, meta?: object, errors?: object }`."
  },
  servers: [
    {
      url: "http://localhost:8000/api",
      description: "Local Development Server"
    },
    {
      url: "http://127.0.0.1:8000/api",
      description: "Localhost Alternative"
    }
  ],
  tags: [
    { name: "01 Public & Marketing", description: "Public marketing, catalog, articles, newsletter and contact APIs" },
    { name: "02 Customer Booking Engine", description: "Postcode availability check, booking drafts, payment pre-auth, and references" },
    { name: "03 Customer Reviews", description: "Token verification and customer review submission" },
    { name: "04 Authentication", description: "Engineer and Super Admin authentication via Laravel Sanctum" },
    { name: "05 Engineer Dashboard & Jobs", description: "Engineer workflow, job lifecycle, digital checklists, schedule, earnings, and profile" },
    { name: "06 Super Admin Operations", description: "Platform oversight, bookings management, engineer roster, payouts, CMS, and inquiries" }
  ],
  components: {
    securitySchemes: {
      SanctumBearerAuth: {
        type: "http",
        scheme: "bearer",
        bearerFormat: "Sanctum Token",
        description: "Enter your Sanctum bearer token obtained from /auth/engineer/login or /auth/admin/login."
      }
    },
    schemas: {
      StandardSuccess: {
        type: "object",
        properties: {
          success: { type: "boolean", example: true },
          message: { type: "string", example: "Operation completed successfully." },
          data: { type: "object" }
        }
      },
      StandardError: {
        type: "object",
        properties: {
          success: { type: "boolean", example: false },
          message: { type: "string", example: "An error occurred." },
          errors: {
            type: "object",
            additionalProperties: {
              type: "array",
              items: { type: "string" }
            }
          }
        }
      },
      StandardPaginated: {
        type: "object",
        properties: {
          success: { type: "boolean", example: true },
          message: { type: "string", example: "Records retrieved successfully." },
          data: { type: "array", items: { type: "object" } },
          meta: {
            type: "object",
            properties: {
              current_page: { type: "integer", example: 1 },
              last_page: { type: "integer", example: 5 },
              per_page: { type: "integer", example: 15 },
              total: { type: "integer", example: 75 },
              from: { type: "integer", example: 1 },
              to: { type: "integer", example: 15 }
            }
          },
          links: {
            type: "object",
            properties: {
              first: { type: "string" },
              last: { type: "string" },
              prev: { type: "string", nullable: true },
              next: { type: "string", nullable: true }
            }
          }
        }
      }
    }
  },
  paths: {
    "/health": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "Platform Health Check",
        description: "Returns the operational status, application name, runtime environment, and current timestamp.",
        responses: {
          200: {
            description: "Service is healthy",
            content: {
              "application/json": {
                schema: {
                  type: "object",
                  properties: {
                    success: { type: "boolean", example: true },
                    message: { type: "string", example: "MCS Network API is running" },
                    app: { type: "string", example: "MCS Network" },
                    environment: { type: "string", example: "local" },
                    timestamp: { type: "string", example: "2026-09-14T10:00:00+00:00" }
                  }
                }
              }
            }
          }
        }
      }
    },
    "/services": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "List all active public services",
        description: "Retrieves list of active services including pricing tiers, features, and checklist outlines.",
        responses: {
          200: {
            description: "List of active services",
            content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } }
          }
        }
      }
    },
    "/services/{slug}": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "Get Service detail by ID or slug",
        parameters: [
          { name: "slug", in: "path", required: true, description: "Service numeric ID (e.g. 1) or URL slug (e.g. habitation-checks)", schema: { type: "string", example: "1" } }
        ],
        responses: {
          200: { description: "Service details with checklists", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Service not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/news": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "List published news articles",
        parameters: [
          { name: "category", in: "query", schema: { type: "string" }, description: "Filter by category slug or numeric ID" },
          { name: "search", in: "query", schema: { type: "string" }, description: "Search by title" },
          { name: "page", in: "query", schema: { type: "integer", default: 1 } }
        ],
        responses: {
          200: { description: "Paginated published articles", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/news/categories": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "List news categories",
        responses: {
          200: { description: "List of news categories with article counts", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/news/{slug}": {
      get: {
        tags: ["01 Public & Marketing"],
        summary: "Get news article by ID or slug",
        parameters: [
          { name: "slug", in: "path", required: true, description: "Article numeric ID (e.g. 1) or URL slug (e.g. why-annual-habitation-checks-are-critical)", schema: { type: "string", example: "1" } }
        ],
        responses: {
          200: { description: "Article details", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Article not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/contact": {
      post: {
        tags: ["01 Public & Marketing"],
        summary: "Submit contact inquiry",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["name", "email", "message"],
                properties: {
                  name: { type: "string", example: "John Smith" },
                  email: { type: "string", format: "email", example: "john@example.com" },
                  phone: { type: "string", example: "07700 900222" },
                  subject: { type: "string", example: "Service Enquiry" },
                  message: { type: "string", example: "Looking for an annual Habitation check in Leeds." }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Inquiry submitted successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/newsletter/subscribe": {
      post: {
        tags: ["01 Public & Marketing"],
        summary: "Subscribe to newsletter",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["email"],
                properties: {
                  email: { type: "string", format: "email", example: "subscriber@example.com" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Subscribed successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/engineers/apply": {
      post: {
        tags: ["01 Public & Marketing"],
        summary: "Submit engineer partnership application",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["name", "email", "phone", "postcode", "service_radius_miles"],
                properties: {
                  name: { type: "string", example: "James Bennett" },
                  email: { type: "string", format: "email", example: "james.engineer@example.com" },
                  phone: { type: "string", example: "07700 900555" },
                  business_name: { type: "string", example: "Bennett Mobile Servicing Ltd" },
                  postcode: { type: "string", example: "LS1 4DY" },
                  service_radius_miles: { type: "integer", example: 35 },
                  qualifications: { type: "array", items: { type: "string" }, example: ["ACOPS Gas", "NCC Certified"] },
                  experience_years: { type: "integer", example: 8 },
                  notes: { type: "string", example: "Fully equipped mobile van covering West Yorkshire." }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Application submitted successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },

    // 02 Customer Booking Engine
    "/booking/check-availability": {
      post: {
        tags: ["02 Customer Booking Engine"],
        summary: "Check engineer availability and radius coverage by UK postcode",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["postcode"],
                properties: {
                  postcode: { type: "string", example: "LS1 1AA" },
                  date: { type: "string", format: "date", example: "2026-09-18" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Coverage details and available time slots", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/bookings": {
      post: {
        tags: ["02 Customer Booking Engine"],
        summary: "Create booking draft with vehicle and selected services",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["service_ids", "customer_name", "customer_email", "customer_postcode", "vehicle_type"],
                properties: {
                  service_ids: { type: "array", items: { type: "integer" }, example: [1] },
                  customer_name: { type: "string", example: "Alice Walker" },
                  customer_email: { type: "string", format: "email", example: "alice@example.com" },
                  customer_phone: { type: "string", example: "07700 900333" },
                  customer_address: { type: "string", example: "42 Meadow Lane" },
                  customer_city: { type: "string", example: "Leeds" },
                  customer_postcode: { type: "string", example: "LS1 1AA" },
                  preferred_date: { type: "string", format: "date", example: "2026-09-20" },
                  preferred_time_slot: { type: "string", enum: ["morning", "afternoon"], example: "morning" },
                  vehicle_type: { type: "string", enum: ["motorhome", "caravan", "campervan"], example: "motorhome" },
                  vehicle_make: { type: "string", example: "Swift" },
                  vehicle_model: { type: "string", example: "Kon-Tiki 649" },
                  registration_number: { type: "string", example: "AB24 CDE" },
                  notes: { type: "string", example: "Parked on private driveway." }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Booking draft created with Stripe client secret", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/booking/confirm": {
      post: {
        tags: ["02 Customer Booking Engine"],
        summary: "Confirm booking, verify payment hold, and dispatch engineer",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["booking_reference"],
                properties: {
                  booking_reference: { type: "string", example: "MCS-2026-XXXXX" },
                  payment_intent_id: { type: "string", example: "pi_mock_123456789" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Booking confirmed and engineer matched", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Booking not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/bookings/{reference}": {
      get: {
        tags: ["02 Customer Booking Engine"],
        summary: "Lookup booking by reference number or ID",
        parameters: [
          { name: "reference", in: "path", required: true, description: "Booking numeric ID (e.g. 1) or reference string (e.g. MCS-2026-ZR2UT)", schema: { type: "string", example: "1" } }
        ],
        responses: {
          200: { description: "Booking details with vehicle and service status", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Booking not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/webhooks/stripe": {
      post: {
        tags: ["02 Customer Booking Engine"],
        summary: "Stripe Webhook Receiver",
        description: "Handles asynchronous Stripe events including payment_intent.amount_capturable_updated and charge.captured.",
        responses: {
          200: { description: "Webhook received acknowledgment", content: { "application/json": { schema: { type: "object", properties: { received: { type: "boolean", example: true } } } } } }
        }
      }
    },

    // 03 Customer Reviews
    "/reviews/verify/{token}": {
      get: {
        tags: ["03 Customer Reviews"],
        summary: "Verify customer review submission token or ID",
        parameters: [
          { name: "token", in: "path", required: true, description: "Review numeric ID (e.g. 1) or unique submission token", schema: { type: "string", example: "1" } }
        ],
        responses: {
          200: { description: "Token is valid and booking details returned", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Invalid or expired review token", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/reviews/submit": {
      post: {
        tags: ["03 Customer Reviews"],
        summary: "Submit customer verified review",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["token", "overall_rating", "punctuality_rating", "quality_rating", "communication_rating"],
                properties: {
                  token: { type: "string", example: "sample-token-abc-123" },
                  overall_rating: { type: "integer", minimum: 1, maximum: 5, example: 5 },
                  punctuality_rating: { type: "integer", minimum: 1, maximum: 5, example: 5 },
                  quality_rating: { type: "integer", minimum: 1, maximum: 5, example: 5 },
                  communication_rating: { type: "integer", minimum: 1, maximum: 5, example: 5 },
                  comment: { type: "string", example: "Outstanding engineer. Very polite, clean and completed the full habitation check efficiently." }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Review submitted successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          422: { description: "Validation error", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },

    // 04 Authentication
    "/auth/engineer/login": {
      post: {
        tags: ["04 Authentication"],
        summary: "Engineer Login",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["email", "password"],
                properties: {
                  email: { type: "string", format: "email", example: "dave@mcsnetwork.co.uk" },
                  password: { type: "string", format: "password", example: "Password123!" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Login successful with Bearer token", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          401: { description: "Invalid credentials", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/auth/engineer/set-password": {
      post: {
        tags: ["04 Authentication"],
        summary: "Engineer set initial password (Onboarding)",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["token", "password", "password_confirmation"],
                properties: {
                  token: { type: "string" },
                  password: { type: "string", format: "password", example: "NewSecurePass123!" },
                  password_confirmation: { type: "string", format: "password", example: "NewSecurePass123!" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Password set successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/auth/engineer/forgot-password": {
      post: {
        tags: ["04 Authentication"],
        summary: "Engineer forgot password request",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["email"],
                properties: { email: { type: "string", format: "email", example: "dave@mcsnetwork.co.uk" } }
              }
            }
          }
        },
        responses: {
          200: { description: "Reset link dispatched", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/auth/engineer/reset-password": {
      post: {
        tags: ["04 Authentication"],
        summary: "Engineer reset password with token",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["email", "token", "password", "password_confirmation"],
                properties: {
                  email: { type: "string", format: "email" },
                  token: { type: "string" },
                  password: { type: "string", format: "password" },
                  password_confirmation: { type: "string", format: "password" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Password reset successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/auth/engineer/me": {
      get: {
        tags: ["04 Authentication"],
        summary: "Get current authenticated engineer profile",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Profile data", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          401: { description: "Unauthenticated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/auth/engineer/logout": {
      post: {
        tags: ["04 Authentication"],
        summary: "Engineer Logout",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Logged out and token revoked", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/auth/admin/login": {
      post: {
        tags: ["04 Authentication"],
        summary: "Super Admin Login",
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["email", "password"],
                properties: {
                  email: { type: "string", format: "email", example: "admin@mcsnetwork.co.uk" },
                  password: { type: "string", format: "password", example: "Password123!" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Administrator login successful with Bearer token", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          401: { description: "Invalid admin credentials", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/auth/admin/me": {
      get: {
        tags: ["04 Authentication"],
        summary: "Get current authenticated super admin",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Admin user data", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          401: { description: "Unauthenticated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/auth/admin/logout": {
      post: {
        tags: ["04 Authentication"],
        summary: "Super Admin Logout",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Logged out and token revoked", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },

    // 05 Engineer Dashboard & Jobs
    "/engineer/dashboard": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Engineer live dashboard KPIs and today's schedule",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Dashboard statistics and current active assignments", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "List engineer jobs by lifecycle tab",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "tab", in: "query", schema: { type: "string", enum: ["new", "accepted", "in_progress", "completed"] }, description: "Filter by status tab" },
          { name: "page", in: "query", schema: { type: "integer", default: 1 } }
        ],
        responses: {
          200: { description: "Paginated list of jobs", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/engineer/jobs/{id}": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Get full job details and digital checklist items",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Job detail with checklist template", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Job not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/accept": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Accept an assigned job",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Job accepted successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/decline": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Decline an assigned job with reason",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: { reason: { type: "string", example: "Van maintenance scheduled for this day." } }
              }
            }
          }
        },
        responses: {
          200: { description: "Job declined and unassigned", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/start": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Start work on accepted job (In Progress)",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Job status moved to in_progress", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/checklist": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Save checklist responses and progress",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["responses"],
                properties: {
                  responses: {
                    type: "array",
                    items: {
                      type: "object",
                      required: ["checklist_item_id", "status"],
                      properties: {
                        checklist_item_id: { type: "integer", example: 1 },
                        status: { type: "string", enum: ["pass", "fail", "advisory", "na"], example: "pass" },
                        notes: { type: "string", example: "Tightness reading normal at 37mbar." },
                        reading_value: { type: "string", example: "37 mbar" }
                      }
                    }
                  }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Checklist saved successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/photos": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Upload proof of work photo",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "multipart/form-data": {
              schema: {
                type: "object",
                required: ["photo"],
                properties: {
                  photo: { type: "string", format: "binary" },
                  caption: { type: "string", example: "Regulator test gauge" }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Photo uploaded successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/photos/{photoId}": {
      delete: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Delete uploaded photo",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } },
          { name: "photoId", in: "path", required: true, schema: { type: "integer", example: 1 } }
        ],
        responses: {
          200: { description: "Photo deleted successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/jobs/{id}/complete": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Complete job, trigger Stripe funds capture, and credit earnings",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Job completed and earnings credited", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/schedule": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Get engineer weekly schedule and hours",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Weekly availability schedule", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      put: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Update engineer weekly working hours",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["schedule"],
                properties: {
                  schedule: {
                    type: "array",
                    items: {
                      type: "object",
                      required: ["day_of_week", "start_time", "end_time", "is_available"],
                      properties: {
                        day_of_week: { type: "integer", minimum: 0, maximum: 6, example: 1 },
                        start_time: { type: "string", example: "08:00" },
                        end_time: { type: "string", example: "17:00" },
                        is_available: { type: "boolean", example: true }
                      }
                    }
                  }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Schedule updated successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/availability": {
      put: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Toggle instant dispatch availability status",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["is_available"],
                properties: { is_available: { type: "boolean", example: true } }
              }
            }
          }
        },
        responses: {
          200: { description: "Availability toggled successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/earnings": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Get engineer earnings ledger and balance summary",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Earnings ledger and balance", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/payment-methods": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "List engineer saved bank accounts",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "List of masked bank accounts", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Add and securely encrypt bank account details",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["account_holder", "bank_name", "account_number", "sort_code"],
                properties: {
                  account_holder: { type: "string", example: "Dave Miller" },
                  bank_name: { type: "string", example: "Barclays Bank" },
                  account_number: { type: "string", example: "12345678" },
                  sort_code: { type: "string", example: "20-04-15" }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Bank account saved and encrypted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/payment-methods/{id}": {
      delete: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Remove bank account",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Bank account removed", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/payouts/request": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Request withdrawal payout from available earnings",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["amount", "payment_method_id"],
                properties: {
                  amount: { type: "number", format: "float", example: 350.00 },
                  payment_method_id: { type: "integer", example: 1 }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Payout request submitted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/payouts": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Get payout history and status",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "List of payout requests and statuses", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/profile": {
      get: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Get engineer profile details",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Engineer profile and qualifications", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      put: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Update engineer contact info & coverage radius",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: {
                  phone: { type: "string", example: "07700 900101" },
                  service_area: { type: "string", example: "Leeds & West Yorkshire" },
                  service_radius_miles: { type: "integer", example: 40 },
                  postcode: { type: "string", example: "LS1 1AA" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Profile updated successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/profile/avatar": {
      post: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Upload profile avatar photo",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "multipart/form-data": {
              schema: {
                type: "object",
                required: ["avatar"],
                properties: { avatar: { type: "string", format: "binary" } }
              }
            }
          }
        },
        responses: {
          200: { description: "Avatar updated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/engineer/change-password": {
      put: {
        tags: ["05 Engineer Dashboard & Jobs"],
        summary: "Change engineer password",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["current_password", "new_password", "new_password_confirmation"],
                properties: {
                  current_password: { type: "string", format: "password" },
                  new_password: { type: "string", format: "password" },
                  new_password_confirmation: { type: "string", format: "password" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Password updated successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },

    // 06 Super Admin Operations
    "/admin/overview": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Super Admin Platform Overview KPIs",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Gross revenue, commission, bookings count, and active engineers", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/bookings": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List all bookings with filters",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "status", in: "query", schema: { type: "string" }, description: "Filter by status" },
          { name: "search", in: "query", schema: { type: "string" }, description: "Search by ref or customer" },
          { name: "page", in: "query", schema: { type: "integer", default: 1 } }
        ],
        responses: {
          200: { description: "Paginated bookings list", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/bookings/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get booking detail with vehicle, payments, and checklist",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Booking detail", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } },
          404: { description: "Booking not found", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardError" } } } }
        }
      }
    },
    "/admin/bookings/{id}/assign-engineer": {
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Assign or reassign engineer to booking",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["engineer_id"],
                properties: { engineer_id: { type: "integer", example: 1 } }
              }
            }
          }
        },
        responses: {
          200: { description: "Engineer assigned successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/bookings/{id}/cancel": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Cancel booking and release Stripe pre-auth hold",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: { reason: { type: "string", example: "Customer requested cancellation." } }
              }
            }
          }
        },
        responses: {
          200: { description: "Booking cancelled and hold released", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/engineers": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List engineer roster with live metrics",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "status", in: "query", schema: { type: "string" } },
          { name: "search", in: "query", schema: { type: "string" } },
          { name: "page", in: "query", schema: { type: "integer", default: 1 } }
        ],
        responses: {
          200: { description: "Paginated roster of engineers", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/engineers/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get engineer detail and audit logs",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Engineer full profile", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/engineers/{id}/status": {
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Update engineer account status (active/suspended)",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["is_active"],
                properties: { is_active: { type: "boolean", example: true } }
              }
            }
          }
        },
        responses: {
          200: { description: "Status updated successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/applications": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List incoming engineer partnership applications",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "status", in: "query", schema: { type: "string", enum: ["pending", "approved", "rejected"] } }
        ],
        responses: {
          200: { description: "List of applications", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/applications/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get application details",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Application details", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/applications/{id}/approve": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Approve application and auto-create engineer account",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Application approved and onboarding email dispatched", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/applications/{id}/reject": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Reject engineer partnership application",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: { reason: { type: "string", example: "Currently not accepting applications in this postcode sector." } }
              }
            }
          }
        },
        responses: {
          200: { description: "Application marked as rejected", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/services": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List all services for administration",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "List of all services", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Create a new service with checklist items",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["name", "slug", "price_from", "duration_minutes"],
                properties: {
                  name: { type: "string", example: "Solar Panel & Battery Health Check" },
                  slug: { type: "string", example: "solar-panel-battery-health-check" },
                  short_description: { type: "string", example: "Full test of solar controller, inverter and leisure batteries." },
                  price_from: { type: "number", example: 120.00 },
                  price_is_tbc: { type: "boolean", example: false },
                  duration_minutes: { type: "integer", example: 90 },
                  icon: { type: "string", example: "sun" },
                  features: { type: "array", items: { type: "string" }, example: ["Voc / Isc Solar Yield Test", "State of Charge Load Test"] },
                  checklists: {
                    type: "array",
                    items: {
                      type: "object",
                      required: ["section", "item_name"],
                      properties: {
                        section: { type: "string", example: "Solar Array" },
                        item_name: { type: "string", example: "Inspect panel mounting brackets & seal" }
                      }
                    }
                  }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Service created successfully", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/services/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get service details for editing",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Service details", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Update existing service",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: {
                  name: { type: "string" },
                  price_from: { type: "number" },
                  duration_minutes: { type: "integer" },
                  is_active: { type: "boolean" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Service updated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      delete: {
        tags: ["06 Super Admin Operations"],
        summary: "Delete service",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Service deleted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/services/{id}/checklists": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Add checklist item to service template",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["section", "item_name"],
                properties: {
                  section: { type: "string", example: "Gas System" },
                  item_name: { type: "string", example: "Check gas bottle strap & locker venting" }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Checklist item added", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/services/{id}/checklists/{checklistId}": {
      delete: {
        tags: ["06 Super Admin Operations"],
        summary: "Remove checklist item from service",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } },
          { name: "checklistId", in: "path", required: true, schema: { type: "integer", example: 1 } }
        ],
        responses: {
          200: { description: "Checklist item removed", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/payouts": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List engineer payout requests",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [
          { name: "status", in: "query", schema: { type: "string", enum: ["pending", "approved", "rejected"] } }
        ],
        responses: {
          200: { description: "List of payout requests with bank details", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/payouts/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get payout request details",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Payout request detail", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/payouts/{id}/approve": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Approve engineer payout request and record transfer reference",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: {
                  transaction_reference: { type: "string", example: "BACS-TRANSFER-994821" },
                  notes: { type: "string", example: "Approved and sent via faster payments." }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Payout marked as approved", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/payouts/{id}/reject": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Reject engineer payout request and refund ledger balance",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["rejection_reason"],
                properties: { rejection_reason: { type: "string", example: "Sort code does not match bank records." } }
              }
            }
          }
        },
        responses: {
          200: { description: "Payout rejected and balance returned to engineer", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/categories": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List news categories (admin)",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Categories list", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Create news category",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["name", "slug"],
                properties: {
                  name: { type: "string", example: "Maintenance Guides" },
                  slug: { type: "string", example: "maintenance-guides" }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Category created", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/categories/{id}": {
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Update news category",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: { name: { type: "string" }, slug: { type: "string" } }
              }
            }
          }
        },
        responses: {
          200: { description: "Category updated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      delete: {
        tags: ["06 Super Admin Operations"],
        summary: "Delete news category",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Category deleted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/articles": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List all articles with draft/published state",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Paginated articles", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      },
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Create new article",
        security: [{ SanctumBearerAuth: [] }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                required: ["title", "slug", "content"],
                properties: {
                  title: { type: "string", example: "Essential Winterisation Tips" },
                  slug: { type: "string", example: "essential-winterisation-tips" },
                  category_id: { type: "integer", example: 1 },
                  excerpt: { type: "string", example: "How to properly drain down your water tanks." },
                  content: { type: "string", example: "<p>Winter frost can cause thousands of pounds of damage...</p>" },
                  is_published: { type: "boolean", example: true }
                }
              }
            }
          }
        },
        responses: {
          201: { description: "Article created", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/articles/{id}": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Get article details",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Article detail", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Update article",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        requestBody: {
          required: true,
          content: {
            "application/json": {
              schema: {
                type: "object",
                properties: {
                  title: { type: "string" },
                  content: { type: "string" },
                  is_published: { type: "boolean" }
                }
              }
            }
          }
        },
        responses: {
          200: { description: "Article updated", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      },
      delete: {
        tags: ["06 Super Admin Operations"],
        summary: "Delete article",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Article deleted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/articles/{id}/toggle-publish": {
      post: {
        tags: ["06 Super Admin Operations"],
        summary: "Toggle article published status",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Publication status toggled", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/contacts": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List customer inquiries",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "List of inquiries", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/contacts/{id}/resolve": {
      put: {
        tags: ["06 Super Admin Operations"],
        summary: "Mark customer inquiry as resolved",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Inquiry resolved", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/contacts/{id}": {
      delete: {
        tags: ["06 Super Admin Operations"],
        summary: "Delete inquiry",
        security: [{ SanctumBearerAuth: [] }],
        parameters: [{ name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }],
        responses: {
          200: { description: "Inquiry deleted", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardSuccess" } } } }
        }
      }
    },
    "/admin/subscribers": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "List newsletter subscribers",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: { description: "Paginated newsletter subscribers", content: { "application/json": { schema: { $ref: "#/components/schemas/StandardPaginated" } } } }
        }
      }
    },
    "/admin/subscribers/export": {
      get: {
        tags: ["06 Super Admin Operations"],
        summary: "Export newsletter subscribers as CSV",
        security: [{ SanctumBearerAuth: [] }],
        responses: {
          200: {
            description: "CSV file download",
            content: { "text/csv": { schema: { type: "string" } } }
          }
        }
      }
    }
  }
};

const outputPath = path.join(__dirname, '../docs/api-spec.json');
fs.writeFileSync(outputPath, JSON.stringify(spec, null, 2), 'utf-8');
console.log(`Successfully generated OpenAPI 3.0 specification with ${Object.keys(spec.paths).length} paths at ${outputPath}`);
