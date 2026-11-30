import { notFound } from "next/navigation";
import ErrorPage from "../error";

export default function ErrorPreview() {
  if (process.env.NODE_ENV !== "development") notFound();

  return <ErrorPage />;
}
