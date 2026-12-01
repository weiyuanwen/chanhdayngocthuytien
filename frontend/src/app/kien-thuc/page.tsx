import { StorefrontShell } from "@/components/storefront-shell";
import { JournalPage, journalMetadata, type JournalSearch } from "@/components/journal-page";

export function generateMetadata({ searchParams }: { searchParams: JournalSearch }) {
  return journalMetadata(searchParams);
}

export default function Page({ searchParams }: { searchParams: JournalSearch }) {
  return <StorefrontShell><JournalPage searchParams={searchParams} /></StorefrontShell>;
}
