import type { NextConfig } from "next";

// The public website is plain HTML in /public. These rewrites serve it at
// clean URLs ("/" and "/leistungen") as well as the existing ".html" links.
// Admin, API routes and PWA features can be added later under src/app.
const nextConfig: NextConfig = {
  async rewrites() {
    return {
      beforeFiles: [
        { source: "/", destination: "/index.html" },
        {
          source: "/:page(unternehmen|leistungen|kontakt|impressum|datenschutz)",
          destination: "/:page.html",
        },
      ],
      afterFiles: [],
      fallback: [],
    };
  },
};

export default nextConfig;
