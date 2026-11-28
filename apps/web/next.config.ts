import "@mcs-network-monoripo/env/web";
import type { NextConfig } from "next";
import { existsSync } from "node:fs";
import { dirname, join, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const appDir = dirname(fileURLToPath(import.meta.url));
const workspaceRoot = resolve(appDir, "../..");
const monorepoRoot = existsSync(join(workspaceRoot, "packages")) ? workspaceRoot : appDir;

const nextConfig: NextConfig = {
  outputFileTracingRoot: monorepoRoot,
  transpilePackages: ["@mcs-network-monoripo/env"],
  images: {
    dangerouslyAllowLocalIP: true,
    remotePatterns: [
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "localhost",
        pathname: "/**",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        pathname: "/**",
      },
      {
        protocol: "https",
        hostname: "**",
      },
      {
        protocol: "http",
        hostname: "**",
      },
    ],
  },
  turbopack: {
    root: monorepoRoot,
    rules: {
      "*.svg": {
        loaders: ["@svgr/webpack"],
        as: "*.js",
      },
    },
  },
  async rewrites() {
    const backendBase =
      process.env.BACKEND_URL ||
      process.env.API_INTERNAL_URL?.replace(/\/api\/?$/, "") ||
      process.env.NEXT_PUBLIC_API_URL?.replace(/\/api\/?$/, "") ||
      "http://127.0.0.1:8000";

    return [
      {
        source: "/storage/:path*",
        destination: `${backendBase}/storage/:path*`,
      },
    ];
  },
  async redirects() {
    return [
      {
        source: "/mcs-network-expands-coverage-south-west",
        destination: "/news/mcs-network-expands-coverage-south-west",
        permanent: true,
      },
    ];
  },
};

let configExport = nextConfig;

if (process.env.ANALYZE === "true") {
  try {
    // eslint-disable-next-line @typescript-eslint/no-require-imports
    const withBundleAnalyzer = require("@next/bundle-analyzer")({
      enabled: true,
    });
    configExport = withBundleAnalyzer(nextConfig);
  } catch {
    console.warn(
      "[next.config] @next/bundle-analyzer requested but not installed. Run `bun add -d @next/bundle-analyzer` to enable."
    );
  }
}

export default configExport;
