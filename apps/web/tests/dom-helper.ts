/**
 * @file tests/dom-helper.ts
 * @description JSDOM setup and testing utilities for React component tests in Bun.
 */

import { JSDOM } from "jsdom";
import React, { act } from "react";
import { createRoot, type Root } from "react-dom/client";

// Initialize global JSDOM environment
const dom = new JSDOM("<!doctype html><html><body><div id=\"root\"></div></body></html>", {
  url: "http://localhost:3000",
  pretendToBeVisual: true,
});

(globalThis as any).window = dom.window;
(globalThis as any).document = dom.window.document;
(globalThis as any).navigator = dom.window.navigator;
(globalThis as any).HTMLElement = dom.window.HTMLElement;
(globalThis as any).HTMLInputElement = dom.window.HTMLInputElement;
(globalThis as any).HTMLButtonElement = dom.window.HTMLButtonElement;
(globalThis as any).HTMLTextAreaElement = dom.window.HTMLTextAreaElement;
(globalThis as any).HTMLSelectElement = dom.window.HTMLSelectElement;
(globalThis as any).customElements = dom.window.customElements;
(globalThis as any).localStorage = dom.window.localStorage;
(globalThis as any).sessionStorage = dom.window.sessionStorage;
(globalThis as any).Event = dom.window.Event;
(globalThis as any).MouseEvent = dom.window.MouseEvent;
(globalThis as any).KeyboardEvent = dom.window.KeyboardEvent;
(globalThis as any).InputEvent = dom.window.InputEvent;
(globalThis as any).IS_REACT_ACT_ENVIRONMENT = true;

// Mock window.scrollTo and matchMedia
dom.window.scrollTo = () => {};
(dom.window as any).matchMedia = () => ({
  matches: false,
  addListener: () => {},
  removeListener: () => {},
  addEventListener: () => {},
  removeEventListener: () => {},
  dispatchEvent: () => false,
});

// Storage for active root
let activeRoot: Root | null = null;
let container: HTMLDivElement | null = null;

export async function renderComponent(element: React.ReactElement) {
  if (activeRoot && container) {
    await act(async () => {
      activeRoot?.unmount();
    });
    container.remove();
  }

  container = document.createElement("div");
  document.body.appendChild(container);
  activeRoot = createRoot(container);

  await act(async () => {
    activeRoot?.render(element);
  });

  return {
    container,
    findByText: (text: string | RegExp) => {
      const all = container?.querySelectorAll("*") || [];
      for (const el of all) {
        const content = el.textContent || "";
        if (typeof text === "string" ? content.includes(text) : text.test(content)) {
          return el;
        }
      }
      return null;
    },
    findAllByText: (text: string | RegExp) => {
      const results: Element[] = [];
      const all = container?.querySelectorAll("*") || [];
      for (const el of all) {
        const content = el.textContent || "";
        if (typeof text === "string" ? content.includes(text) : text.test(content)) {
          results.push(el);
        }
      }
      return results;
    },
    querySelector: (selector: string) => container?.querySelector(selector) || null,
    querySelectorAll: (selector: string) => container?.querySelectorAll(selector) || [],
  };
}

export async function cleanupDom() {
  if (activeRoot && container) {
    await act(async () => {
      activeRoot?.unmount();
    });
    activeRoot = null;
    container.remove();
    container = null;
  }
  document.body.innerHTML = "";
}

export async function fireClick(element: Element | null) {
  if (!element) throw new Error("Element to click not found");
  await act(async () => {
    element.dispatchEvent(new dom.window.MouseEvent("click", { bubbles: true, cancelable: true }));
  });
}

export async function fireChange(element: HTMLInputElement | HTMLTextAreaElement | Element | null, value: string) {
  if (!element) throw new Error("Element to change not found");
  await act(async () => {
    (element as HTMLInputElement).value = value;
    element.dispatchEvent(new dom.window.Event("input", { bubbles: true }));
    element.dispatchEvent(new dom.window.Event("change", { bubbles: true }));
  });
}
