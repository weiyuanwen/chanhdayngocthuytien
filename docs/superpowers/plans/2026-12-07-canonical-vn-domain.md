# Canonical .vn domain implementation plan

1. Reproduce old-domain references in public metadata and CMS content. Check the source paths of the logo and share images.
2. Canonicalize the old domain in URL generation, existing published content and the WordPress import. Keep checked-in media paths and unrelated domains intact.
3. Verify the production build with legacy configuration and CMS fixtures. Check canonical metadata, rendered content, images, and the API tests.
4. Push one issue commit and verify the deployed storefront before closing #44.
