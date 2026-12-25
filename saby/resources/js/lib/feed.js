import { api } from './api.js';
import { ticker } from './ticker.js';

/**
 * One poller per URL, shared by every component that shows the same device.
 * The dashboard renders both the monitoring card and the device mock-up for
 * one unit; without sharing they would poll the same endpoint twice.
 */
const feeds = new Map();

export function createFeed(fetcher, schedule) {
    return function subscribe(url, interval, listener) {
        let feed = feeds.get(url);
        if (!feed) {
            feed = { listeners: new Set(), interval, stop: null, last: undefined };
            feed.refresh = async () => {
                let result;
                try {
                    result = { data: await fetcher(url), error: null };
                } catch (error) {
                    result = { data: feed.last?.data ?? null, error };
                }
                feed.last = result;
                feed.listeners.forEach((fn) => fn(result));
                return result;
            };
            feeds.set(url, feed);
        }

        feed.listeners.add(listener);
        if (feed.last) listener(feed.last);

        if (!feed.stop || interval < feed.interval) {
            feed.stop?.();
            feed.interval = Math.min(interval, feed.interval);
            feed.stop = schedule(feed.interval, feed.refresh);
            if (feed.listeners.size === 1) feed.refresh();
        }

        return {
            refresh: () => feed.refresh(),
            unsubscribe() {
                feed.listeners.delete(listener);
                if (feed.listeners.size === 0) {
                    feed.stop?.();
                    feeds.delete(url);
                }
            },
        };
    };
}

/** For tests: forget every shared feed. */
export function resetFeeds() {
    feeds.forEach((feed) => feed.stop?.());
    feeds.clear();
}

/** The app-wide feed: JSON over the session (api) on a background-safe timer (ticker). */
export const subscribeFeed = createFeed(api, ticker);
