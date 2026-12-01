"use client";
import { useRef } from "react";
import { Search, X } from "lucide-react";

export function StoreSearchField({
  label,
  placeholder,
  value,
  onChange,
  disabled = false,
  count,
}: {
  label: string;
  placeholder: string;
  value: string;
  onChange: (value: string) => void;
  disabled?: boolean;
  count?: string;
}) {
  const input = useRef<HTMLInputElement>(null);
  return (
    <div className="store-search">
      <Search size={20} aria-hidden="true" />
      <label>
        <span className="sr-only">{label}</span>
        <input
          ref={input}
          role="searchbox"
          type="text"
          inputMode="search"
          enterKeyHint="search"
          autoCorrect="off"
          autoCapitalize="none"
          spellCheck={false}
          disabled={disabled}
          value={value}
          placeholder={placeholder}
          onChange={(event) => onChange(event.target.value)}
        />
      </label>
      {value && (
        <button
          className="store-search-clear"
          type="button"
          aria-label="Xóa từ khóa"
          disabled={disabled}
          onClick={() => {
            onChange("");
            input.current?.focus({ preventScroll: true });
          }}
        >
          <X size={18} aria-hidden="true" />
        </button>
      )}
      {count !== undefined && <span role="status">{count}</span>}
    </div>
  );
}
