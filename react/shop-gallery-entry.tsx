import * as React from "react";
import { createRoot } from "react-dom/client";
import PictureRailGallery, { type PictureRailItem } from "../components/ui/picture-rail-gallery";

type Payload = {
  items: Array<PictureRailItem & { href?: string; variantId?: number }>;
  eyebrow?: string;
  heading?: string;
  caption?: string;
  browseHref?: string;
};

function ShopGalleryApp({ payload }: { payload: Payload }) {
  const items = payload.items ?? [];
  const [active, setActive] = React.useState<number | null>(items.length ? 0 : null);
  const [busy, setBusy] = React.useState<number | null>(null);
  const href = active !== null && items[active]?.href ? items[active]?.href : (payload.browseHref ?? "#");
  const cta = active !== null ? "View print" : "Browse prints";
  const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null)?.content ?? "";

  function notify(message: string) {
    const Swal = (window as { Swal?: { fire: (options: unknown) => void } }).Swal;
    if (Swal) {
      Swal.fire({
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 2600,
        timerProgressBar: true,
        background: "#1A1A1A",
        color: "#FFFFFF",
        title: message,
      });
      return;
    }
    window.alert(message);
  }

  async function sendCart(item: Payload["items"][number], buyNow: boolean) {
    if (!item?.variantId || busy !== null) return;
    setBusy(item.variantId);
    try {
      const form = new FormData();
      form.set("csrf_token", csrf);
      form.set("variant_id", String(item.variantId));
      form.set("frame", "none");
      form.set("qty", "1");
      form.set("op", buyNow ? "buy_now" : "add");
      if (buyNow) form.set("buy_now", "1");

      const res = await fetch(`${(window as { ASK_BASE?: string }).ASK_BASE ?? "/"}actions/cart_action.php`, {
        method: "POST",
        body: form,
        credentials: "same-origin",
        headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" },
      });
      const data = await res.json();
      if (!data?.ok) {
        notify(data?.message || "Could not add this print.");
        return;
      }
      const badge = document.querySelector("[data-cart-count]") as HTMLElement | null;
      if (badge && typeof data.count === "number") {
        badge.textContent = String(data.count);
        badge.hidden = data.count < 1;
      }
      if (buyNow && data.redirect) {
        window.location.href = data.redirect;
        return;
      }
      notify(data?.message || "Added to cart.");
    } catch (error) {
      console.error("Could not update cart", error);
      notify("Could not update cart.");
    } finally {
      setBusy(null);
    }
  }

  return (
    <div className="shop-react-gallery">
      <PictureRailGallery
        items={items}
        eyebrow={payload.eyebrow}
        heading={payload.heading}
        caption={payload.caption}
        autoplay
        interval={2800}
        active={active}
        onActiveChange={setActive}
        showFaceToggle={false}
        detailActions={(item) => (
          <>
            <button
              type="button"
              onClick={() => void sendCart(item as Payload["items"][number], false)}
              disabled={busy === (item as Payload["items"][number]).variantId}
              className="inline-flex items-center justify-center rounded-full border border-border px-4 py-2 text-sm font-medium text-foreground outline-none transition-colors hover:bg-foreground hover:text-background focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-60"
            >
              {busy === (item as Payload["items"][number]).variantId ? "Adding..." : "Add to cart"}
            </button>
            <button
              type="button"
              onClick={() => void sendCart(item as Payload["items"][number], true)}
              disabled={busy === (item as Payload["items"][number]).variantId}
              className="inline-flex items-center justify-center rounded-full bg-foreground px-4 py-2 text-sm font-medium text-background outline-none transition-[transform,box-shadow] hover:-translate-y-px hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-60"
            >
              {busy === (item as Payload["items"][number]).variantId ? "Working..." : "Checkout now"}
            </button>
          </>
        )}
        action={
          <a
            href={href}
            className="inline-flex items-center justify-center rounded-full bg-foreground px-5 py-2.5 text-sm font-medium text-background shadow-sm outline-none transition-[transform,box-shadow] hover:-translate-y-px hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background motion-reduce:transition-none"
          >
            {cta}
          </a>
        }
      />
    </div>
  );
}

function mount() {
  const rootEl = document.querySelector("[data-shop-react-gallery]");
  const dataEl = document.getElementById("shop-react-gallery-data");
  if (!rootEl || !dataEl) return;

  let payload: Payload | null = null;
  try {
    payload = JSON.parse(dataEl.textContent || "{}");
  } catch (error) {
    console.error("Could not parse shop gallery payload", error);
    return;
  }
  if (!payload?.items?.length) return;

  createRoot(rootEl).render(<ShopGalleryApp payload={payload} />);
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", mount, { once: true });
} else {
  mount();
}
