import { notFound, permanentRedirect } from "next/navigation";

export default async function Page({ params }: { params: Promise<{ slug: string; number: string }> }) {
  const { slug, number } = await params;
  if (!/^[1-9][0-9]*$/.test(number)) notFound();
  permanentRedirect(`/danh-muc/${slug}?page=${number}`);
}
