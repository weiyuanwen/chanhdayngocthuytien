import { notFound } from "next/navigation";
import { categories } from "@/data/storefront";
import { StorefrontShell } from "@/components/storefront-shell";
import { JournalPage, journalMetadata, type JournalSearch } from "@/components/journal-page";

type Props = {
  params: Promise<{ slug: string }>;
  searchParams: JournalSearch;
};

export function generateStaticParams() {
  return categories.map(({ slug }) => ({ slug }));
}

export async function generateMetadata({ params, searchParams }: Props) {
  const { slug } = await params;
  const category = categories.find(item => item.slug === slug);
  if (!category) return {};
  return journalMetadata(searchParams, category.slug);
}

export default async function Page({ params, searchParams }: Props) {
  const { slug } = await params;
  if (!categories.some(item => item.slug === slug)) notFound();
  return <StorefrontShell><JournalPage category={slug} searchParams={searchParams} /></StorefrontShell>;
}
