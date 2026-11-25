export type SearchResult = {
  href:string;
  title:string;
  description:string;
  image:string;
  category:string;
  kind:"product"|"article"|"page";
  featured:boolean;
};
