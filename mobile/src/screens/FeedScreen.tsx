import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  FlatList,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  RefreshControl,
  TouchableOpacity,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { Post } from '../types';
import { colors } from '../theme/colors';
import { api } from '../services/api';
import { PostCard } from '../components/PostCard';

export const FeedScreen = ({ navigation }: any) => {
  const [posts, setPosts] = useState<Post[]>([]);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [hasMore, setHasMore] = useState(true);

  // Trending tags state
  const [trends, setTrends] = useState<{ word: string; count: number }[]>([]);
  const [selectedTag, setSelectedTag] = useState<string | null>(null);

  const fetchTrends = async () => {
    try {
      const res = await api.get('/trends');
      if (res.data?.success && res.data?.data) {
        setTrends(res.data.data);
      }
    } catch (e) {
      // silent
    }
  };

  const fetchPosts = async (targetPage = 1, shouldRefresh = false, tag: string | null = selectedTag) => {
    try {
      let endpoint = `/posts?page=${targetPage}&limit=10`;
      if (tag) {
        endpoint = `/hashtags/${encodeURIComponent(tag)}?page=${targetPage}&limit=10`;
      }

      const res = await api.get(endpoint);
      if (res.data?.success) {
        const newPosts: Post[] = res.data.data;
        if (shouldRefresh || targetPage === 1) {
          setPosts(newPosts);
        } else {
          setPosts(prev => [...prev, ...newPosts]);
        }
        setHasMore(newPosts.length === 10);
        setPage(targetPage);
      }
    } catch (e) {
      console.warn('Error loading posts:', e);
    } finally {
      setIsLoading(false);
      setIsRefreshing(false);
    }
  };

  useEffect(() => {
    fetchTrends();
    fetchPosts(1);
  }, []);

  const handleSelectTag = (tag: string | null) => {
    setSelectedTag(tag);
    setIsLoading(true);
    fetchPosts(1, true, tag);
  };

  const handleRefresh = useCallback(() => {
    setIsRefreshing(true);
    fetchTrends();
    fetchPosts(1, true, selectedTag);
  }, [selectedTag]);

  const handleLoadMore = () => {
    if (!isLoading && hasMore) {
      fetchPosts(page + 1, false, selectedTag);
    }
  };

  const renderTrendingBar = () => {
    if (trends.length === 0) return null;

    return (
      <View style={styles.trendingContainer}>
        <View style={styles.trendingHeader}>
          <Ionicons name="flash" size={14} color="#f59e0b" />
          <Text style={styles.trendingTitle}>Trending Topics</Text>
        </View>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.trendingScroll}
        >
          <TouchableOpacity
            style={[styles.trendChip, selectedTag === null && styles.trendChipActive]}
            onPress={() => handleSelectTag(null)}
          >
            <Text style={[styles.trendChipText, selectedTag === null && styles.trendChipTextActive]}>
              All Posts
            </Text>
          </TouchableOpacity>

          {trends.map((t, idx) => {
            const isSelected = selectedTag === t.word;
            return (
              <TouchableOpacity
                key={idx}
                style={[styles.trendChip, isSelected && styles.trendChipActive]}
                onPress={() => handleSelectTag(isSelected ? null : t.word)}
              >
                <Text style={[styles.trendChipText, isSelected && styles.trendChipTextActive]}>
                  #{t.word}
                </Text>
                <Text style={[styles.trendCount, isSelected && styles.trendCountActive]}>
                  {t.count}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>
    );
  };

  return (
    <View style={styles.container}>
      {/* Top Header Bar Icons */}
      <View style={styles.topNavRow}>
        <Text style={styles.brandTitle}>hapifyMe <Text style={styles.brandBadge}>v2.0</Text></Text>
        <View style={styles.topNavActions}>
          <TouchableOpacity
            style={styles.navIconBtn}
            onPress={() => navigation.navigate('Friends')}
          >
            <Ionicons name="people-outline" size={20} color={colors.text} />
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.navIconBtn}
            onPress={() => navigation.navigate('SavedPosts')}
          >
            <Ionicons name="bookmark-outline" size={20} color={colors.text} />
          </TouchableOpacity>

          <TouchableOpacity
            style={styles.navIconBtn}
            onPress={() => navigation.navigate('Notifications')}
          >
            <Ionicons name="notifications-outline" size={20} color={colors.text} />
          </TouchableOpacity>
        </View>
      </View>

      {renderTrendingBar()}

      {isLoading && posts.length === 0 ? (
        <View style={styles.loadingContainer}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Loading feed...</Text>
        </View>
      ) : (
        <FlatList
          data={posts}
          keyExtractor={(item) => item.id.toString()}
          renderItem={({ item }) => (
            <PostCard
              post={item}
              onPress={() => navigation.navigate('PostDetail', { postId: item.id })}
              onCommentPress={() => navigation.navigate('PostDetail', { postId: item.id })}
              onTagPress={(tag) => handleSelectTag(tag)}
            />
          )}
          contentContainerStyle={styles.listContent}
          refreshControl={
            <RefreshControl
              refreshing={isRefreshing}
              onRefresh={handleRefresh}
              tintColor={colors.primary}
              colors={[colors.primary]}
            />
          }
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.5}
          ListEmptyComponent={
            <View style={styles.emptyContainer}>
              <Ionicons name="newspaper-outline" size={54} color={colors.textLight} />
              <Text style={styles.emptyTitle}>
                {selectedTag ? `No posts under #${selectedTag}` : 'No Posts Yet'}
              </Text>
              <Text style={styles.emptySubtitle}>Be the first to share something with friends!</Text>
            </View>
          }
        />
      )}

      {/* Floating Action Button (Compose Post) */}
      <TouchableOpacity
        style={styles.fab}
        activeOpacity={0.85}
        onPress={() => navigation.navigate('CreatePost', { onPostCreated: () => fetchPosts(1, true) })}
      >
        <Ionicons name="pencil" size={24} color="#0f172a" />
      </TouchableOpacity>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  topNavRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 12,
    backgroundColor: colors.cardBackground,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  brandTitle: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
  },
  brandBadge: {
    fontSize: 11,
    color: colors.primary,
    fontWeight: '700',
  },
  topNavActions: {
    flexDirection: 'row',
    gap: 8,
  },
  navIconBtn: {
    backgroundColor: colors.inputBackground,
    padding: 8,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
  },
  trendingContainer: {
    backgroundColor: colors.cardBackground,
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  trendingHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: 16,
    marginBottom: 6,
    gap: 5,
  },
  trendingTitle: {
    color: colors.textMuted,
    fontSize: 12,
    fontWeight: '700',
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  trendingScroll: {
    paddingHorizontal: 16,
    gap: 8,
  },
  trendChip: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.inputBackground,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    gap: 5,
  },
  trendChipActive: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
  },
  trendChipText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  trendChipTextActive: {
    color: '#0f172a',
    fontWeight: '800',
  },
  trendCount: {
    color: colors.textLight,
    fontSize: 11,
  },
  trendCountActive: {
    color: '#0f172a',
  },
  listContent: {
    paddingVertical: 14,
  },
  loadingContainer: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  loadingText: {
    color: colors.textMuted,
    fontSize: 15,
    marginTop: 12,
  },
  emptyContainer: {
    paddingTop: 80,
    alignItems: 'center',
    paddingHorizontal: 32,
  },
  emptyTitle: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '700',
    marginTop: 16,
  },
  emptySubtitle: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
    marginTop: 6,
  },
  fab: {
    position: 'absolute',
    bottom: 24,
    right: 20,
    width: 58,
    height: 58,
    borderRadius: 29,
    backgroundColor: colors.primary,
    justifyContent: 'center',
    alignItems: 'center',
    shadowColor: colors.primary,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.4,
    shadowRadius: 10,
    elevation: 6,
  },
});
