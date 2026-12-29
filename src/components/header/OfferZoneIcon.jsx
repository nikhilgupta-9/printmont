import React from "react";
import { TbTag, TbPercentage, TbGift, TbFlame, TbBolt } from "react-icons/tb";

// Maps the admin-selected icon key (offer-zone-menu.php) to its react-icon.
const ICON_MAP = {
  tag: TbTag,
  percent: TbPercentage,
  gift: TbGift,
  fire: TbFlame,
  flash: TbBolt,
};

export default function OfferZoneIcon({ icon, size = 16, className }) {
  const Icon = ICON_MAP[icon] || TbTag;
  return <Icon size={size} className={className} aria-hidden="true" />;
}
