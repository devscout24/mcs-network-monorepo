declare module "bun:test" {
  export function describe(name: string, fn: () => void): void;
  export function it(name: string, fn: () => void | Promise<void>): void;
  export function expect<T = unknown>(actual: T): {
    toBe(expected: unknown): void;
    toEqual(expected: unknown): void;
    toBeDefined(): void;
    toBeUndefined(): void;
    toBeNull(): void;
    toBeGreaterThan(expected: number): void;
    toBeGreaterThanOrEqual(expected: number): void;
    toBeLessThan(expected: number): void;
    toBeLessThanOrEqual(expected: number): void;
    toContain(expected: unknown): void;
    toThrow(expected?: unknown): void;
    toHaveBeenCalledWith(...args: unknown[]): void;
    toHaveBeenCalledTimes(expected: number): void;
    not: {
      toBe(expected: unknown): void;
      toEqual(expected: unknown): void;
      toContain(expected: unknown): void;
      toThrow(expected?: unknown): void;
    };
  };

  export interface MockFunction<T extends (...args: any[]) => any = (...args: any[]) => any> {
    (...args: Parameters<T>): ReturnType<T>;
    mock: {
      calls: Parameters<T>[];
      results: { type: "return" | "throw"; value: ReturnType<T> }[];
    };
    mockImplementation(fn: (...args: any[]) => any): this;
    mockReturnValue(val: any): this;
  }

  export interface MockInstance {
    <T extends (...args: any[]) => any>(fn?: T): MockFunction<T>;
    module(moduleName: string, factory: () => any): void;
  }

  export const mock: MockInstance;
  export function beforeEach(fn: () => void | Promise<void>): void;
  export function afterEach(fn: () => void | Promise<void>): void;
}
