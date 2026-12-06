import { StorefrontShell } from "@/components/storefront-shell";
import { JournalPage, journalMetadata, type JournalSearch } from "@/components/journal-page";

type Props = {
  params: Promise<{ slug: string }>;
  searchParams: JournalSearch;
};

export async function generateMetadata({ params, searchParams }: Props) {
  const { slug } = await params;
  return journalMetadata(searchParams, slug);
}

export default async function Page({ params, searchParams }: Props) {
  const { slug } = await params;
  return <StorefrontShell><JournalPage category={slug} searchParams={searchParams} /></StorefrontShell>;
}
