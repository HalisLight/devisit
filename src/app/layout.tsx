import type { ReactNode } from "react";

// Root layout for future app routes (admin, API, PWA).
// The public website itself is served from /public as static HTML.
export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html lang="de">
      <body>{children}</body>
    </html>
  );
}
