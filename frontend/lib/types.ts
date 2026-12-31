export type Product = {
  id: number;
  name: string;
  slug: string;
  short_description: string;
  price: number;
  regular_price: number;
  on_sale: boolean;
  image: string | null;
  image_srcset?: string | null;
  categories: string[];
};

export type Variation = {
  id: number;
  attributes: Record<string, string>;
  price: number;
  regular_price: number;
  on_sale: boolean;
  in_stock: boolean;
};
